import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import dotenv from "dotenv";
import express from "express";
import cors from "cors";
import mysql from "mysql2/promise";
import { GoogleGenAI } from "@google/genai";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const laravelRoot = path.resolve(__dirname, "..");

dotenv.config({ path: path.join(__dirname, ".env") });

const laravelEnvPath = path.join(laravelRoot, ".env");
const laravelEnv = fs.existsSync(laravelEnvPath)
  ? dotenv.parse(fs.readFileSync(laravelEnvPath, "utf8"))
  : {};

const appUrl = (
  process.env.LARAVEL_APP_URL ||
  laravelEnv.APP_URL ||
  "http://localhost:8000"
).replace(/\/+$/, "");

const db = mysql.createPool({
  host: laravelEnv.DB_HOST || "127.0.0.1",
  port: Number(laravelEnv.DB_PORT || 3306),
  user: laravelEnv.DB_USERNAME || "root",
  password: laravelEnv.DB_PASSWORD || "",
  database: laravelEnv.DB_DATABASE || "balikin_id",
  waitForConnections: true,
  connectionLimit: 5,
});

// Arahkan tombol barang ke route publik User (bukan route /admin)
function buildReportUrl(id, type) {
  const normalizedType = String(type || "").toLowerCase();
  if (normalizedType === "found") return `${appUrl}/found-items/${id}`;
  if (normalizedType === "lost") return `${appUrl}/lost-items/${id}`;
  return `${appUrl}/search`;
}

// Deteksi path foto di folder public Laravel
function buildPhotoUrl(photo) {
  if (!photo) return null;
  const clean = String(photo).trim().replace(/\\/g, "/");
  if (!clean) return null;
  if (/^https?:\/\//i.test(clean)) return clean;

  const noSlash = clean.replace(/^\/+/, "");
  const publicDir = path.join(laravelRoot, "public");
  if (fs.existsSync(path.join(publicDir, noSlash))) {
    return `${appUrl}/${noSlash}`;
  }
  if (fs.existsSync(path.join(publicDir, "storage", noSlash))) {
    return `${appUrl}/storage/${noSlash}`;
  }
  return `${appUrl}/storage/${noSlash}`;
}

const app = express();
app.use(cors());
app.use(express.json());
app.use(express.static(path.join(__dirname, "public")));

const ai = new GoogleGenAI({
  apiKey: process.env.GEMINI_API_KEY || laravelEnv.GEMINI_API_KEY,
});

const SYSTEM_INSTRUCTION = `
Kamu adalah asisten virtual resmi website BALIKIN-ID (platform Lost & Found / Barang Hilang & Temuan).
Jawablah dengan ramah, singkat, jelas, dan dalam Bahasa Indonesia.

Panduan Sistem BALIKIN-ID untuk Pengguna:
- Daftar Barang Ditemukan: ${appUrl}/found-items
- Daftar Barang Hilang: ${appUrl}/lost-items
- Pencarian: ${appUrl}/search
- Untuk melapor barang hilang (/lost-items/create), melapor barang temuan (/found-items/create), atau mengajukan klaim barang, pengguna harus login terlebih dahulu lalu membuka halaman detail barangnya.

Aturan Penting & Privasi:
1. Kamu hanya bersifat READ-ONLY (tidak bisa mengubah, menambah, atau menghapus data di sistem).
2. Selalu gunakan tool database untuk mencari data nyata di MySQL. Jangan pernah mengarang data barang.
3. Saat menyebut barang dari database, SELALU cantumkan ID-nya dengan format #ID (contoh: #12) agar kartu gambar & tombol link ke halaman barang tersebut muncul otomatis untuk pengguna.
4. ATURAN PRIVASI KETAT: Kamu TIDAK MEMILIKI akses dan TIDAK BOLEH memberikan data pribadi siapa pun (email, nomor HP, nama/username pelapor, detail lokasi privat, ciri identifikasi rahasia, bukti kepemilikan, klaim user lain, atau log admin). Jika pengguna menanyakan data pribadi pemilik/penemu barang, jelaskan dengan sopan bahwa demi privasi, informasi tersebut dirahasiakan dan pengguna dapat menekan tombol "Lihat Barang" untuk melihat halaman barang atau mengajukan klaim resmi di website.
`;

// Hanya tool data publik barang & kategori (zero data privasi user/admin)
const tools = [
  {
    type: "function",
    name: "get_public_overview",
    description: "Mengambil daftar kategori aktif dan jumlah statistik laporan barang hilang/temuan publik.",
    parameters: { type: "object", properties: {} },
  },
  {
    type: "function",
    name: "search_reports",
    description: "Mencari laporan publik barang hilang (lost) atau ditemukan (found) berdasarkan kata kunci, tipe, kategori, lokasi, atau status.",
    parameters: {
      type: "object",
      properties: {
        keyword: { type: "string", description: "Kata kunci judul, deskripsi, warna, info tambahan, atau lokasi." },
        type: { type: "string", description: "Tipe laporan: 'lost' atau 'found'." },
        category: { type: "string", description: "Nama atau slug kategori." },
        location: { type: "string", description: "Area lokasi barang." },
        status: { type: "string", description: "Status laporan." },
        limit: { type: "integer", description: "Jumlah maksimal hasil (default 6, maks 15)." },
      },
    },
  },
  {
    type: "function",
    name: "get_report_detail",
    description: "Mengambil detail publik satu laporan berdasarkan ID (tanpa data pribadi pelapor).",
    parameters: {
      type: "object",
      properties: {
        report_id: { type: "integer", description: "ID laporan." },
      },
      required: ["report_id"],
    },
  },
];

function createToolHandlers(collectedReports) {
  return {
    async get_public_overview() {
      const [categories] = await db.query(
        "SELECT id, name, slug, description FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC"
      );
      const [reportStats] = await db.query(
        "SELECT type, status, COUNT(*) AS total FROM reports WHERE deleted_at IS NULL AND status != 'draft' GROUP BY type, status"
      );
      return { categories, reportStats };
    },

    async search_reports(args = {}) {
      const conditions = ["r.deleted_at IS NULL", "r.status != 'draft'"];
      const params = [];

      if (args.status) {
        conditions.push("r.status = ?");
        params.push(args.status);
      }
      if (args.type) {
        conditions.push("r.type = ?");
        params.push(args.type);
      }
      if (args.category) {
        conditions.push("(c.name LIKE ? OR c.slug LIKE ?)");
        params.push(`%${args.category}%`, `%${args.category}%`);
      }
      if (args.location) {
        conditions.push("r.location_area LIKE ?");
        params.push(`%${args.location}%`);
      }
      if (args.keyword) {
        const kw = `%${args.keyword}%`;
        conditions.push(
          "(r.title LIKE ? OR r.description LIKE ? OR r.color LIKE ? OR r.additional_info LIKE ? OR r.location_area LIKE ? OR c.name LIKE ?)"
        );
        params.push(kw, kw, kw, kw, kw, kw);
      }

      const safeLimit = Math.min(Math.max(Number(args.limit) || 6, 1), 15);
      const sql = `
        SELECT r.id, r.type, r.title, r.description, r.color, r.additional_info,
               r.location_area, r.event_at, r.status, r.photo, r.published_at, r.created_at,
               c.name AS category_name
        FROM reports r
        LEFT JOIN categories c ON r.category_id = c.id
        WHERE ${conditions.join(" AND ")}
        ORDER BY r.created_at DESC
        LIMIT ${safeLimit}
      `;
      const [rows] = await db.query(sql, params);
      const enriched = rows.map((r) => {
        const item = {
          ...r,
          url: buildReportUrl(r.id, r.type),
          photo_url: buildPhotoUrl(r.photo),
        };
        collectedReports.set(r.id, item);
        return item;
      });
      return { total_found: enriched.length, reports: enriched };
    },

    async get_report_detail(args = {}) {
      const id = Number(args.report_id);
      if (!id) return { error: "report_id tidak valid" };

      const [reports] = await db.query(
        `SELECT r.id, r.type, r.title, r.description, r.color, r.additional_info,
                r.location_area, r.event_at, r.status, r.published_at, r.photo, r.created_at,
                c.name AS category_name
         FROM reports r
         LEFT JOIN categories c ON r.category_id = c.id
         WHERE r.id = ? AND r.deleted_at IS NULL AND r.status != 'draft'`,
        [id]
      );
      if (reports.length === 0) return { error: `Laporan ID ${id} tidak ditemukan.` };

      const r = reports[0];
      const enriched = {
        ...r,
        url: buildReportUrl(r.id, r.type),
        photo_url: buildPhotoUrl(r.photo),
      };
      collectedReports.set(r.id, enriched);
      return { report: enriched };
    },
  };
}

app.post("/api/chat", async (req, res) => {
  try {
    const { message, previousInteractionId } = req.body;
    if (!message) {
      return res.status(400).json({ error: "Pesan tidak boleh kosong." });
    }

    const collectedReports = new Map();
    const toolHandlers = createToolHandlers(collectedReports);
    let input = message;
    let currentPrevId = previousInteractionId || undefined;
    let interaction;

    for (let round = 0; round < 5; round++) {
      interaction = await ai.interactions.create({
        model: "gemini-3.5-flash-lite",
        system_instruction: SYSTEM_INSTRUCTION,
        input,
        tools,
        ...(currentPrevId && { previous_interaction_id: currentPrevId }),
      });

      const steps = interaction.steps ?? interaction.outputs ?? [];
      const calls = steps.filter((s) => s.type === "function_call");
      if (calls.length === 0) break;

      const functionResults = [];
      for (const call of calls) {
        let parsedArgs = call.arguments || {};
        if (typeof parsedArgs === "string") {
          try { parsedArgs = JSON.parse(parsedArgs); } catch { parsedArgs = {}; }
        }
        const handler = toolHandlers[call.name];
        let resultData;
        try {
          resultData = handler
            ? await handler(parsedArgs)
            : { error: `Tool ${call.name} tidak ditemukan` };
        } catch (dbErr) {
          console.error(`DB Error di ${call.name}:`, dbErr.message);
          resultData = { error: "Gagal membaca database." };
        }

        functionResults.push({
          type: "function_result",
          name: call.name,
          call_id: call.id,
          result: [{ type: "text", text: JSON.stringify(resultData) }],
        });
      }

      input = functionResults;
      currentPrevId = interaction.id;
    }

    const replyText =
      interaction.output_text ||
      (interaction.steps || [])
        .filter((s) => s.type === "text")
        .map((s) => s.text)
        .join("\n") ||
      "Maaf, saya tidak dapat memproses jawaban saat ini.";

    const mentionedIds = [...replyText.matchAll(/(?:#|\bID\s*)(\d+)\b/gi)].map((m) => Number(m[1]));
    let selectedCards = [];
    for (const id of mentionedIds) {
      if (collectedReports.has(id) && !selectedCards.some((c) => c.id === id)) {
        selectedCards.push(collectedReports.get(id));
      }
    }
    if (selectedCards.length === 0 && collectedReports.size > 0) {
      selectedCards = [...collectedReports.values()].slice(0, 4);
    }

    const cards = selectedCards.slice(0, 5).map((r) => ({
      id: r.id,
      type: String(r.type || "").toLowerCase(),
      status: r.status,
      title: r.title,
      color: r.color,
      location_area: r.location_area,
      category_name: r.category_name,
      photo_url: r.photo_url,
      url: r.url,
    }));

    res.json({
      reply: replyText,
      interactionId: interaction.id,
      cards,
    });
  } catch (error) {
    console.error("Error Gemini/Server:", error);
    res.status(500).json({ error: "Maaf, sistem sedang sibuk." });
  }
});

const PORT = Number(process.env.PORT || 3000);
db.query("SELECT 1")
  .then(() => {
    console.log(`Terhubung ke MySQL database: ${laravelEnv.DB_DATABASE || "balikin_id"}`);
    console.log(`Mode User Publik Aktif -> /found-items/{id} & /lost-items/{id}`);
    app.listen(PORT, () => {
      console.log(`Mesin AI Chatbot berjalan di http://localhost:${PORT}`);
    });
  })
  .catch((err) => {
    console.error("Gagal konek ke MySQL! Pastikan Laragon/XAMPP/MySQL menyala:", err.message);
  });