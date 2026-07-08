FROM python:3.11-slim

WORKDIR /app

# Install curl for the reindex trigger call
RUN apt-get update && apt-get install -y curl && rm -rf /var/lib/apt/lists/*

# Install Python dependencies (code is mounted as a volume at runtime)
COPY pyproject.toml .
RUN pip install --no-cache-dir -e .

COPY entrypoint.sh .
RUN chmod +x entrypoint.sh

CMD ["./entrypoint.sh"]
