# Jaza Energy Assessment System - Design Documentation

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Query Optimization Strategies](#query-optimization-strategies)
3. [Caching Strategy](#caching-strategy)
4. [Data Volume Management](#data-volume-management)
5. [Design Trade-offs](#design-trade-offs)
6. [Performance Considerations](#performance-considerations)
7. [Scalability Decisions](#scalability-decisions)

## Architecture Overview

The Jaza Energy Assessment System is built on Laravel framework with a focus on high-throughput webhook processing and efficient data management for IoT telemetry.

### Core Components

- **Webhook Processing Layer**: Secure webhook reception with HMAC verification
- **Queue-Based Processing**: Asynchronous job processing for scalability
- **Data Storage Layer**: Optimized database schema with proper indexing
- **API Layer**: RESTful endpoints for data retrieval and analysis
- **Caching Layer**: Redis-based caching for performance optimization

### Key Design Patterns

- **Command Pattern**: Jobs for async processing
- **Repository Pattern**: Eloquent models for data access
- **Strategy Pattern**: Different processing strategies for various data types
- **Observer Pattern**: Event-driven architecture for alerts

## Query Optimization Strategies

### Database Indexing Strategy

#### Primary Tables Indexing

```sql
-- Telemetry table optimized for time-series queries
- PRIMARY KEY (id)
- INDEX idx_device_recorded (device_id, recorded_at)
- INDEX idx_recorded_at (recorded_at)
- INDEX idx_device_id (device_id)

-- Daily aggregates optimized for date range queries
- PRIMARY KEY (id)
- INDEX idx_device_date (device_id, date)
- INDEX idx_date (date)

-- Alerts optimized for device-specific queries
- PRIMARY KEY (id)
- INDEX idx_device_created (device_id, created_at)
- INDEX idx_severity (severity)
```

### Query Optimization Techniques

#### 1. Chunked Processing for Large Datasets

```php
// ProcessSendWebhookJob.php - Line 44
Telemetry::with('device')
    ->where('recorded_at', '<=', $since)
    ->chunk(50, function ($data) use (&$failed) {
        // Process in chunks to prevent memory exhaustion
    });
```

**Rationale**: Processing 50 records at a time prevents memory overload when dealing with thousands of telemetry records.

#### 2. Eager Loading to Prevent N+1 Queries

```php
// DataController.php - Line 21
$devices = Devices::with('location')
    ->when(!empty($validated['status']), function ($query) use ($validated) {
        // Filter conditions
    });
```

**Rationale**: Pre-loading relationships eliminates N+1 query problems, reducing database round trips from O(n) to O(1).

#### 3. Bulk Operations for Performance

```php
// ProcessWebHookPayload.php - Line 89
Alert::insert($alerts);
```

**Rationale**: Bulk insert operations are significantly faster than individual inserts, especially for multiple alerts.

#### 4. Conditional Query Building

```php
// DataController.php - Lines 22-47
->when(!empty($validated['status']), function ($query) use ($validated) {
    $query->where('status', 'like', "%{$validated['status']}%");
})
```

**Rationale**: Conditional query building ensures only necessary WHERE clauses are added, optimizing query execution plans.

### Database Schema Optimization

#### Decimal Precision Optimization

```sql
voltage DECIMAL(8,2)      -- Supports values up to 999,999.99
current DECIMAL(8,2)      -- Supports values up to 999,999.99
temperature DECIMAL(5,2)  -- Supports values up to 999.99
power_output DECIMAL(10,4) -- High precision for power calculations
```

**Trade-off**: Reduced storage space vs. precision requirements. Chosen based on realistic IoT sensor ranges.

## Caching Strategy

### Multi-Level Caching Architecture

#### 1. Webhook Deduplication Cache

```php
// WebhookController.php - Line 34-43
$dedupeKey = 'webhook:received:' . hash('sha256', $rawBody);
if (Cache::has($dedupeKey)) {
    return response()->json(['status' => 'duplicate'], 200);
}
Cache::put($dedupeKey, true, now()->addMinutes(5));
```

**TTL**: 5 minutes - Balances duplicate prevention with memory usage
**Key Strategy**: SHA-256 hash of raw payload ensures collision resistance

#### 2. Payload Temporary Storage

```php
// WebhookController.php - Line 44-45
$payloadKey = 'webhook:payload:' . now()->timestamp . ':' . str()->ulid();
Cache::put($payloadKey, $payload, now()->addMinutes(30));
```

**TTL**: 30 minutes - Sufficient for job processing while preventing memory bloat
**Key Strategy**: Timestamp + ULID ensures uniqueness and chronological ordering

#### 3. Device Status Caching

```php
// ProcessWebHookPayload.php - Line 42-43
$deviceUids = collect($payload["data"])->pluck('device_uid')->unique();
$devices = Devices::whereIn('device_uid', $deviceUids)->get()->keyBy('device_uid');
```

**Strategy**: In-memory caching within job lifecycle reduces database queries for batch operations

### Cache Eviction Strategy

#### Time-Based Eviction

- Webhook deduplication: 5 minutes
- Payload storage: 30 minutes
- Device lookups: Job lifecycle (automatic)

#### Manual Eviction

```php
// ProcessWebHookPayload.php - Line 95
Cache::forget($this->payloadKey);
```

**Rationale**: Immediate cleanup prevents memory leaks and ensures data consistency

### Redis Configuration Benefits

- **Persistence**: Data survives restarts
- **Cluster Support**: Horizontal scaling capability
- **Memory Efficiency**: Optimized data structures
- **Atomic Operations**: Thread-safe cache operations

## Data Volume Management

### High-Volume Ingestion Strategy

#### 1. Asynchronous Processing Pipeline

```
Webhook Reception → Cache → Queue → Job Processing → Database
```

**Benefits**:

- Immediate webhook acknowledgment (sub-100ms response)
- Backpressure handling through queue depth
- Retry mechanisms for failed processing

#### 2. Batch Processing Design

```php
// ProcessSendWebhookJob.php - Chunk size: 50 records
// ProcessWebHookPayload.php - Bulk insert alerts
```

**Rationale**: Batch operations reduce database connection overhead and improve throughput.

#### 3. Data Partitioning Strategy

#### Time-Based Partitioning (Future Enhancement)

```sql
-- Potential monthly partitioning for telemetry
PARTITION BY RANGE (MONTH(recorded_at)) (
    PARTITION p202401 VALUES LESS THAN (2),
    PARTITION p202402 VALUES LESS THAN (3),
    -- ...
);
```

#### Archive Strategy

- **Soft Deletes**: `telemetries` table includes `deleted_at` for logical deletion
- **Data Retention**: Configurable retention periods for different data types
- **Compression**: JSON payload compression for historical data

### Memory Management

#### Chunked Processing

```php
// Prevents memory exhaustion with large datasets
->chunk(50, function ($data) use (&$failed) {
    // Process 50 records at a time
});
```

#### Resource Limits

- **Job Timeout**: 30 seconds for HTTP requests
- **Memory Limits**: Configured per worker process
- **Queue Depth**: Monitored to prevent backpressure

### Throughput Optimization

#### Connection Pooling

- Database connection reuse
- Redis connection pooling
- HTTP client connection reuse

#### Parallel Processing

```php
// Supervisor configuration - 8 workers
numprocs=8
```

**Capacity**: Each worker processes ~50 records per job, theoretical throughput of ~400 records/second

## Design Trade-offs

### 1. Synchronous vs Asynchronous Processing

**Decision**: Asynchronous webhook processing

**Pros**:

- Fast webhook response times
- Better resilience to downstream failures
- Natural backpressure handling

**Cons**:

- Eventual consistency
- More complex error handling
- Additional infrastructure (queues)

**Mitigation**: Comprehensive logging and retry mechanisms

### 2. Data Normalization vs Performance

**Decision**: Semi-normalized schema with strategic denormalization

**Normalization**:

- Device and location data normalized
- Foreign key relationships maintained

**Denormalization**:

- Raw payload stored as JSON in telemetry
- Daily aggregates pre-calculated

**Trade-off**: Storage space vs query performance

### 3. Cache TTL Decisions

**Short TTL (5 minutes)**: Webhook deduplication

- **Pro**: Prevents memory bloat
- **Con**: Potential duplicate processing within window

**Long TTL (30 minutes)**: Payload storage

- **Pro**: Reliable job processing
- **Con**: Higher memory usage

### 4. Database vs File Storage

**Decision**: Database for structured data, JSON for raw payloads

**Database Storage**:

- Indexed, queryable telemetry data
- Relational integrity

**JSON Storage**:

- Flexible raw payload storage
- Schema evolution support

### 5. Precision vs Storage

**Decimal Precision Choices**:

- Temperature: 5,2 (±999.99°C) - Adequate for most sensors
- Voltage: 8,2 (±999,999.99V) - Covers industrial ranges
- Power: 10,4 (High precision for energy calculations)

**Trade-off**: Storage efficiency vs measurement accuracy

## Performance Considerations

### Response Time Targets

- **Webhook Reception**: < 100ms
- **API Endpoints**: < 500ms
- **Job Processing**: < 30 seconds per batch

### Bottleneck Analysis

#### Potential Bottlenecks

1. **Database Write Operations**: Mitigated with bulk inserts
2. **HTTP Timeouts**: Configured 30-second timeout
3. **Memory Usage**: Chunked processing prevents exhaustion
4. **Queue Depth**: Monitored and scaled horizontally

#### Performance Monitoring

```php
// Logging for performance tracking
Log::info('Webhook sent successfully', ['count' => $data->count()]);
Log::error('Webhook failed', ['status' => $response->status()]);
```

### Optimization Techniques Applied

#### 1. Query Optimization

- Proper indexing strategy
- Eager loading relationships
- Conditional query building

#### 2. Memory Optimization

- Chunked processing
- Resource cleanup
- Efficient data structures

#### 3. Network Optimization

- Connection reuse
- Timeout configuration
- Retry mechanisms

## Scalability Decisions

### Horizontal Scaling Strategy

#### 1. Queue Workers

```ini
# Supervisor configuration
numprocs=8  # Scalable based on load
```

**Scaling Approach**: Increase worker count based on queue depth metrics

#### 2. Database Scaling

- **Read Replicas**: For API endpoints
- **Connection Pooling**: Efficient resource utilization
- **Partitioning**: Future enhancement for large datasets

#### 3. Cache Scaling

- **Redis Cluster**: For high availability
- **Sharding**: Based on key patterns
- **Persistence**: Data durability

### Capacity Planning

#### Current Architecture Capacity

- **Webhook Processing**: ~400 requests/second
- **Database Storage**: Millions of telemetry records
- **Cache Memory**: Configurable based on Redis instance size

#### Scaling Triggers

- Queue depth > 1000 jobs
- API response time > 1 second
- Database CPU > 80%
- Memory usage > 80%

### Future Enhancements

#### 1. Database Sharding

```sql
-- Potential sharding strategy by device_id
SHARD KEY = device_id
```

#### 2. Event Sourcing

- Immutable event log
- Replay capability
- Better audit trails

#### 3. Microservices Architecture

- Separate webhook service
- Dedicated analytics service
- Independent scaling

## Conclusion

The Jaza Energy Assessment System architecture balances performance, scalability, and reliability through strategic design decisions:

- **Query Optimization**: Proper indexing and efficient query patterns
- **Caching Strategy**: Multi-level caching with appropriate TTLs
- **Data Volume Management**: Asynchronous processing and batch operations
- **Trade-offs**: Informed decisions balancing competing requirements

The system is designed to handle high-volume IoT telemetry while maintaining fast response times and data consistency. Future enhancements are planned for increased scale and functionality.

---
