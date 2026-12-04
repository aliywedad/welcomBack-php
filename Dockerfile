FROM php:8.3-cli

WORKDIR /app

COPY public/ ./public/
COPY src/ ./src/
COPY templates/ ./templates/
COPY bin/ ./bin/

# SQLite database + logs live in a persistent volume (survives restarts & redeploys)
ENV SURFRIDER_DATA_DIR=/app/data
RUN mkdir -p /app/data && chmod 750 /app/data
VOLUME ["/app/data"]

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
