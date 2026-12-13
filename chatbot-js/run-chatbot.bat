@echo off
cd chatbot-js
if not exist node_modules (
    echo Menginstall dependency chatbot...
    call npm install
)
if not exist .env (
    set /p APIKEY="Masukkan GEMINI_API_KEY: "
    echo GEMINI_API_KEY=%APIKEY%> .env
)
echo Menjalankan server chatbot di port 3000...
call npm start
