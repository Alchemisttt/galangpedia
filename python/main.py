from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field
import engine

app = FastAPI(title="MLBB Draft Advisor")


class DraftIn(BaseModel):
    first_pick: bool
    picks: list[str] = Field(default_factory=list, max_length=10)


@app.get("/health")
def health():
    return {"source": engine.SOURCE, "heroes": len(engine.HEROES)}


@app.post("/reload")
def reload_heroes():
    engine.reload()
    return health()


@app.get("/heroes")
def heroes():
    return [{"name": h["n"], "role": h["r"]} for h in engine.HEROES]


@app.post("/analyze")
def analyze_draft(body: DraftIn):
    try:
        return engine.analyze(body.first_pick, body.picks)
    except ValueError as e:
        raise HTTPException(status_code=422, detail=str(e))
