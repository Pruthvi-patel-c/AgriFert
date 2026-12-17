"""Pydantic request/response contracts between PHP and Python."""

from __future__ import annotations

from typing import List, Literal, Optional

from pydantic import BaseModel, Field


class ChatMessage(BaseModel):
    role: Literal["user", "assistant"]
    content: str = Field(max_length=4000)


class ProductContext(BaseModel):
    id: int = 0
    slug: str = ""
    name: str = ""
    name_en_txt: str = ""
    category: str = ""
    price: int = 0
    unit: str = ""
    url: str = ""


class ChatContext(BaseModel):
    products: Optional[List[ProductContext]] = None
    user_name: Optional[str] = None
    site: str = "Agrifert"


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=1000)
    history: List[ChatMessage] = Field(default_factory=list, max_length=40)
    lang: Literal["en", "hi", "kn"] = "en"
    context: Optional[ChatContext] = None


class RecommendedProduct(BaseModel):
    slug: str
    name: str
    category: str
    price: int
    unit: str
    url: str
    reason: str = ""


class ChatReply(BaseModel):
    reply: str
    provider: str = "local"
    mode: Literal["llm", "local", "fallback", "error"] = "local"
    model: str = ""
    language: str = "en"
    suggestions: List[str] = Field(default_factory=list)
    products: List[RecommendedProduct] = Field(default_factory=list)
    disclaimer: Optional[str] = None
    latency_ms: int = 0
