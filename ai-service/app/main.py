from __future__ import annotations

import os
from collections.abc import AsyncIterator
from contextlib import asynccontextmanager

from dotenv import load_dotenv
from fastapi import FastAPI

from app.api.keamanan import validasi_konfigurasi_startup
from app.api.insight import router as router_insight
from app.api.klasifikasi import router as router_klasifikasi
from app.api.prediksi import router as prediksi_router
from app.api.rute import router

load_dotenv()


@asynccontextmanager
async def lifespan(_app: FastAPI) -> AsyncIterator[None]:
    validasi_konfigurasi_startup()
    yield


def buat_aplikasi() -> FastAPI:
    is_production = os.getenv("APP_ENV", "local").strip().lower() == "production"
    aplikasi = FastAPI(
        title="Smart Space AI & Analytics Engine",
        description="Python FastAPI service for Smart Space occupancy and utilization analytics.",
        version="1.0.0",
        docs_url=None if is_production else "/docs",
        redoc_url=None if is_production else "/redoc",
        openapi_url=None if is_production else "/openapi.json",
        lifespan=lifespan,
    )
    aplikasi.include_router(router)
    aplikasi.include_router(prediksi_router)
    aplikasi.include_router(router_klasifikasi)
    aplikasi.include_router(router_insight)

    @aplikasi.get("/")
    def root():
        return {
            "service": "Smart Space AI Service",
            "status": "online",
            "version": "1.0.0",
        }

    @aplikasi.get("/health")
    def health_check():
        return {
            "status": "healthy",
        }

    return aplikasi


app = buat_aplikasi()
