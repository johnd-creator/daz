# Python 3.11 slim image for sensor_collector
FROM python:3.11-slim

# Set working directory
WORKDIR /app

# Install system dependencies
RUN apt-get update && apt-get install -y \
    gcc \
    postgresql-client \
    && rm -rf /var/lib/apt/lists/*

# Copy requirements first (for better caching)
COPY requirements.txt .

# Install Python dependencies
RUN pip install --no-cache-dir -r requirements.txt

# Copy application files
COPY modbus_collector.py .
COPY config.yaml .
COPY discover.py .

# Create logs directory
RUN mkdir -p logs

# Set entrypoint (use -u for unbuffered output)
ENTRYPOINT ["python", "-u", "modbus_collector.py"]
