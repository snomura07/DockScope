# DockScope

DockScope is a Laravel-based dashboard for visualizing a local Docker environment from the browser.

## Start

```bash
docker compose -f docker/docker-compose.yml up -d --build
```

Then open `http://localhost:8080`.

## Notes

- The application reads Docker metadata through `/var/run/docker.sock`.
- If the socket is not mounted or the API cannot be reached, the dashboard falls back to sample data.
