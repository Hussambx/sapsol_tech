🚀 SAPSOL AI Resume Classification Agent

A lightweight microservice system that:

Accepts a résumé (PDF/DOC/DOCX/TXT)

Extracts text automatically

Sends it to a Python AI agent

Classifies the candidate into an SAP role (MM, FICO, PM, SD, Basis)

Tech Stack:

Laravel – API backend

FastAPI (Python) – AI agent

Ollama + Llama 3.1 – Local LLM

LangChain – Prompt orchestration

📁 Project Structure
laravel-backend/   → API endpoints + resume upload
ai_agent/          → FastAPI AI microservice

🛠 How to Run (Local)
1️⃣ Laravel Backend
cd laravel-backend
composer install
cp .env.example .env
php artisan key:generate
php artisan serve


Runs at: http://127.0.0.1:8000

2️⃣ AI Agent (FastAPI)
cd ai_agent
pip install -r requirements.txt
uvicorn main:app --host 0.0.0.0 --port 5000


Runs at: http://127.0.0.1:5000/docs

3️⃣ Ollama (LLM)

Install from: https://ollama.com

ollama pull llama3.1:8b
ollama serve


Runs at: http://127.0.0.1:11434

📤 API Endpoints
Upload Resume
POST /api/resume


Body: form-data
Required Field:

Key	Type	Description
resume	File	PDF/DOC/DOCX/TXT resume

The key must be named resume (validated by backend).

Classify Resume
POST /api/match


Returns:

{
  "summary": "...",
  "recommended_role": "MM",
  "skill_gaps": ["..."],
  "learning_tips": ["..."],
  "steps": "..."
}

🧠 Architecture Notes

Laravel uploads and extracts text from the résumé

Sends content to FastAPI

FastAPI uses LangChain + Llama 3.1 to classify the candidate

Simple, single-resume flow for demo purposes

🔧 Improvements (Future Work)

Support multiple resumes (IDs or per-user models)

Better PDF/DOCX parsing for richer text extraction

Stronger prompting & output validation

Add Docker / containerization

Make agent production-ready with authentication + error handling