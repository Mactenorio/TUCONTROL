FROM python:3.11-slim
WORKDIR /srv
RUN pip install --no-cache-dir "piper-tts>=1.3,<2" flask waitress
RUN python -m piper.download_voices es_ES-sharvard-medium
COPY server.py .
ENV OMP_NUM_THREADS=2
USER nobody
CMD ["waitress-serve","--listen=0.0.0.0:5000","--threads=2","server:app"]
