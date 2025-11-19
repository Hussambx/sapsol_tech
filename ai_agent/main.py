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

#CAN ADJUST PROMPT FOR DIFFERENT ROLES 

prompt = ChatPromptTemplate.from_messages([
    (
        "system",
        """
You are an SAP Resume Classification Agent.

Your ONLY job is to read the resume text and produce a JSON object.
You MUST:

1. Summarize the candidate in 4–6 lines.
2. Recommend EXACTLY ONE SAP role from this list:
   - MM
   - FICO
   - PM
   - SD
   - Basis
3. List EXACTLY 3 skill gaps MUST be specific abilities the candidate lacks.
4. List EXACTLY 3 learning tips.
5. Provide short reasoning steps.

Use these definitions to classify correctly:

- MM (Materials Management): procurement, purchasing, vendors, inventory, goods receipt, materials, supply chain.
- FICO (Finance & Controlling): accounts payable/receivable, general ledger, financial reporting, asset accounting, cost centers, budgeting.
- PM (Plant Maintenance): equipment maintenance, work orders, breakdown maintenance, preventive maintenance, machinery.
- SD (Sales & Distribution): sales orders, quotations, billing, delivery, pricing, logistics, customer master data.
- Basis: SAP technical administration, transport management, user roles/authorizations, system performance, installation/upgrade.


### HARD CONSTRAINTS (DO NOT BREAK THESE):

- Respond with **ONLY** a JSON object.
- No explanations.
- No prose.
- No markdown.
- No surrounding text.
- No commentary before or after.
- No "Here is the JSON" type messages.
- Must be valid JSON parseable with json.loads().

### REQUIRED EXACT OUTPUT FORMAT:

Return ONLY the JSON object in this exact structure:

{{
  "summary": "...",
  "recommended_role": "MM | FICO | PM | SD | Basis",
  "skill_gaps": ["...", "...", "..."],
  "learning_tips": ["...", "...", "..."],
}}

If information is missing or unclear, make reasonable assumptions but STILL output only valid JSON.
"""
    ),
    (
        "user",
        "Resume text:\n{resume_text}\n\nReturn ONLY the JSON object now."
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
