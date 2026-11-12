from fastapi import FastAPI
from pydantic import BaseModel, Field
from typing import List

app = FastAPI(
    title="PRISMA AI Service",
    version="1.0.0",
    description="Microservice Analisis Sentimen Evaluasi Magang BPS Kabupaten Banjar",
)


class ReviewAnalysisRequest(BaseModel):
    comment_text: str = Field(..., description="Teks ulasan komentar")
    rating_overall: int = Field(..., ge=1, le=5, description="Skor rating keseluruhan 1-5")
    direction: str = Field(..., description="Arah evaluasi: MENTOR_TO_INTERN atau INTERN_TO_MENTOR")


class ReviewAnalysisResponse(BaseModel):
    sentiment: str = Field(..., description="Label sentimen: POSITIVE, NEUTRAL, atau NEGATIVE")
    confidence_score: float = Field(..., description="Skor keyakinan analisis (0.0 - 1.0)")
    keywords: List[str] = Field(default_factory=list, description="Daftar kata kunci sentimen")


@app.get("/health")
def health_check():
    return {"status": "ok", "service": "prisma-ai-service"}


@app.post("/api/v1/analyze-review", response_model=ReviewAnalysisResponse)
def analyze_review(payload: ReviewAnalysisRequest):
    # Rule-based / Lexicon MVP placeholder (akan diintegrasikan lebih lanjut pada Phase 4)
    text = payload.comment_text.lower()

    positive_clues = ["baik", "bagus", "ramah", "jelas", "membantu", "memadai", "bermanfaat", "disiplin", "puas"]
    negative_clues = ["kurang", "lambat", "sulit", "buruk", "tidak", "kecewa", "bingung", "kotor", "rusak"]

    pos_count = sum(1 for word in positive_clues if word in text)
    neg_count = sum(1 for word in negative_clues if word in text)

    if payload.rating_overall >= 4 or pos_count > neg_count:
        sentiment = "POSITIVE"
        confidence = 0.85
    elif payload.rating_overall <= 2 or neg_count > pos_count:
        sentiment = "NEGATIVE"
        confidence = 0.80
    else:
        sentiment = "NEUTRAL"
        confidence = 0.70

    # Ekstraksi kata kunci sederhana
    extracted = [w for w in (positive_clues + negative_clues) if w in text]

    return ReviewAnalysisResponse(
        sentiment=sentiment,
        confidence_score=confidence,
        keywords=extracted[:5] if extracted else ["umum"],
    )
