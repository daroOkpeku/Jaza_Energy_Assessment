# Jaza Energy Assessment System

A Laravel-based webhook and device telemetry management system for processing and monitoring IoT device data.

## Overview

This application provides:
- **Webhook Reception**: Secure webhook endpoint with HMAC signature verification
- **Device Management**: Track device information, status, and locations
- **Telemetry Data**: Process and store device telemetry and alerts
- **Data Aggregation**: Daily aggregated data reporting
- **API Endpoints**: RESTful API for data retrieval and analysis

## Features

- ✅ Secure webhook processing with signature verification
- ✅ Duplicate webhook prevention
- ✅ Device information management
- ✅ Real-time telemetry data processing
- ✅ Historical data queries with date filtering
- ✅ Daily aggregated data reporting
- ✅ Queue-based job processing
- ✅ Redis caching for performance

## Requirements

- **PHP**: ^8.1
- **Composer**: Latest version
- **MySQL**: 5.7+ or 8.0+
- **Redis**: For caching and queue processing
- **Node.js & NPM**: For frontend assets

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd JazaenergyAssesstment
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 3. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 4. Configure Database

Edit your `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jaza_energy
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. Configure Redis

Edit your `.env` file for Redis configuration:

```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 6. Configure Webhook Settings

Add webhook configuration to your `.env` file:

```env
# Webhook configuration
WEBHOOK_SECRET=your_webhook_secret_key
WEBHOOK_URL=https://your-webhook-endpoint.com/receive
```

### 7. Database Setup

```bash
# Run migrations
php artisan migrate

# Seed database (optional)
php artisan db:seed
```

### 8. Build Frontend Assets

```bash
npm run build
```

### 9. Start the Application

```bash
# Start development server
php artisan serve

# Start queue worker (in separate terminal)
php artisan queue:work
```

## Configuration

### Queue Configuration

For production, configure your queue driver in `.env`:

```env
QUEUE_CONNECTION=redis
```

### Cache Configuration

Redis is recommended for caching:

```env
CACHE_DRIVER=redis
```

## API Endpoints

### Webhook Endpoint

**POST** `/api/webhook/receive`

Receives webhook payloads with HMAC signature verification.

Headers:
- `X-Signature`: HMAC SHA256 signature
- `Content-Type`: application/json

### Device Information

**GET** `/api/deviceInformation`

Query Parameters:
- `status` (optional): Filter by device status
- `region` (optional): Filter by region
- `country` (optional): Filter by country
- `device_type` (optional): Filter by device type
- `limit` (optional): Number of results per page (default: 10)
- `orderby` (optional): Sort order (default: desc)

### Latest Telemetry

**GET** `/api/latestTelemetry`

Returns the latest telemetry data and alerts.

### Telemetry History

**GET** `/api/telemetryHistory`

Query Parameters:
- `device_uid` (optional): Filter by specific device
- `from_date` (optional): Start date (Y-m-d format)
- `to_date` (optional): End date (Y-m-d format)

### Daily Aggregated Data

**GET** `/api/daily_aggregated`

Query Parameters:
- `from_date` (optional): Start date (Y-m-d format)
- `to_date` (optional): End date (Y-m-d format)

## Usage Examples

### Receiving Webhooks

```bash
curl -X POST http://localhost:8000/api/webhook/receive \
  -H "Content-Type: application/json" \
  -H "X-Signature: your_hmac_signature" \
  -d '{
    "data": {
      "device_id": "123",
      "timestamp": "2024-01-01T00:00:00Z",
      "metrics": {...}
    }
  }'
```

### Getting Device Information

```bash
curl "http://localhost:8000/api/deviceInformation?status=active&limit=20"
```

### Getting Telemetry History

```bash
curl "http://localhost:8000/api/telemetryHistory?device_uid=d34f8b5c-e4bc-451b-9bda-fe941d454d8c&from_date=2024-01-01&to_date=2024-01-31"
```

## Development

### Running Tests

```bash
# Run PHPUnit tests
php artisan test

# Run specific test
php artisan test --filter WebhookTest
```

### Code Style

```bash
# Run Laravel Pint for code formatting
./vendor/bin/pint
```

### Database Migrations

```bash
# Create new migration
php artisan make:migration create_new_table

# Run migrations
php artisan migrate

# Rollback migration
php artisan migrate:rollback
```

## Deployment

### Production Setup

1. **Environment Variables**: Set production values in `.env`
2. **Optimize**: Run `php artisan config:cache` and `php artisan route:cache`
3. **Queue Worker**: Set up supervisor to manage queue workers
4. **Scheduler**: Set up cron job for Laravel scheduler:
   ```bash
   * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
   ```

### Supervisor Configuration

Create `/etc/supervisor/conf.d/laravel-worker.conf`:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path-to-your-project/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=8
redirect_stderr=true
stdout_logfile=/path-to-your-project/storage/logs/worker.log
stopwaitsecs=3600
```

## Security Considerations

- **Webhook Security**: Always verify HMAC signatures
- **API Authentication**: Use Laravel Sanctum for API authentication
- **Environment Variables**: Never commit `.env` file to version control
- **Database Security**: Use strong database credentials
- **HTTPS**: Always use HTTPS in production

## Monitoring

### Logging

The application logs to:
- Webhook processing: `storage/logs/laravel.log`
- Queue jobs: `storage/logs/laravel.log`
- Errors: `storage/logs/laravel.log`

### Health Checks

Monitor:
- Queue worker status
- Redis connection
- Database connection
- Disk space

## Troubleshooting

### Common Issues

1. **Queue Jobs Not Processing**: Ensure queue worker is running
2. **Webhook Signature Mismatch**: Check `WEBHOOK_SECRET` configuration
3. **Database Connection Errors**: Verify database credentials and connectivity
4. **Redis Connection Issues**: Check Redis server status and configuration

### Debug Mode

Enable debug mode in `.env` for detailed error messages:

```env
APP_DEBUG=true
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Run tests
5. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
