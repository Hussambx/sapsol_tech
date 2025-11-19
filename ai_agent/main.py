from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import json

from langchain_ollama import ChatOllama
from langchain_core.prompts import ChatPromptTemplate

app = FastAPI()

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

class Resume(BaseModel):
    text: str

# IMPORTANT: make sure this matches `ollama list`
llm = ChatOllama(
    model="llama3.1:8b",  # My local llama is 3.1 may differ per user, see above note 
    temperature=0.2,
)

prompt = ChatPromptTemplate.from_messages([
    (
        "system",
        """
You are an SAP Resume Classification Agent.

Given a resume text, you must:

1. Summarize the candidate in 4–6 lines.
2. Recommend EXACTLY ONE SAP role from this list:
   - MM
   - FICO
   - PM
   - SD
   - Basis
3. List EXACTLY 3 skill gaps.
4. List EXACTLY 3 learning tips.
5. Briefly describe your reasoning steps.

You MUST respond with VALID JSON ONLY in this structure:

{{
  "summary": "...",
  "recommended_role": "MM | FICO | PM | SD | Basis",
  "skill_gaps": ["...", "...", "..."],
  "learning_tips": ["...", "...", "..."],
  "steps": "..."
}}
        """,
    ),
    (
        "user",
        "Resume text:\n{resume_text}\n\nProduce the JSON now."
    ),
])


chain = prompt | llm

@app.post("/agent")
def agent(req: Resume):
    try:
        result = chain.invoke({"resume_text": req.text})
        content = getattr(result, "content", str(result))

        try:
            parsed = json.loads(content)
        except json.JSONDecodeError:
            parsed = {"raw_output": content}

        return parsed

    except Exception as e:
        print("🔥 ERROR in /agent:", repr(e))
        return {"error": str(e)}
