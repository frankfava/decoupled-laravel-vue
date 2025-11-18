# Authentication API - Kotlin Spring Boot

A RESTful authentication API built with Kotlin and Spring Boot, migrated from Laravel 11. This application provides user registration, login, and token-based authentication with encrypted tokens.

## Features

- ✅ User registration with validation
- ✅ User login with JWT token generation
- ✅ Token encryption for enhanced security
- ✅ Token-based authentication
- ✅ Rate limiting (100 req/min for API, 4 req/min for auth)
- ✅ CORS support
- ✅ Comprehensive error handling
- ✅ Database migrations with Flyway
- ✅ Integration tests

## Tech Stack

- **Kotlin** 1.9.21
- **Spring Boot** 3.2.0
- **Spring Security** with JWT
- **Spring Data JPA** with Hibernate
- **PostgreSQL** (production) / **H2** (testing)
- **Flyway** for database migrations
- **Bucket4j** for rate limiting
- **Gradle** with Kotlin DSL

## Prerequisites

- Java 17 or higher
- PostgreSQL database
- Gradle (or use the included wrapper)

## Getting Started

### 1. Clone the repository

```bash
git clone <repository-url>
cd kotlin-server
```

### 2. Configure database

Create a PostgreSQL database:

```sql
CREATE DATABASE authdb;
```

### 3. Set environment variables

Create a `.env` file or set environment variables:

```bash
export DATABASE_URL=jdbc:postgresql://localhost:5432/authdb
export DATABASE_USERNAME=postgres
export DATABASE_PASSWORD=your_password
export JWT_SECRET=your-secret-key-here
export APP_ENCRYPTION_KEY=base64:your-encryption-key-here
```

### 4. Run database migrations

Migrations will run automatically on startup via Flyway.

### 5. Build and run the application

Using Gradle wrapper:

```bash
./gradlew bootRun
```

Or build and run the JAR:

```bash
./gradlew build
java -jar build/libs/auth-api-0.0.1-SNAPSHOT.jar
```

The application will start on `http://localhost:8000`

## API Endpoints

### Public Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/ping/guest` | Health check (no auth) |
| POST | `/api/register` | Register new user |
| POST | `/api/login` | Login user |

### Protected Endpoints

| Method | Endpoint | Description | Headers |
|--------|----------|-------------|---------|
| GET | `/api/ping/auth` | Health check (auth required) | Authorization: Bearer {token} |
| GET | `/api/user` | Get current user | Authorization: Bearer {token} |
| DELETE | `/api/logout` | Logout user | Authorization: Bearer {token} |

## Request/Response Examples

### Register User

**Request:**
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "firstName": "John",
    "lastName": "Doe",
    "email": "john@example.com",
    "password": "password123",
    "passwordConfirmation": "password123"
  }'
```

**Response:**
```json
{
  "user": {
    "id": 1,
    "firstName": "John",
    "lastName": "Doe",
    "email": "john@example.com",
    "name": "John Doe",
    "emailVerifiedAt": null,
    "createdAt": "2025-01-24T12:00:00",
    "updatedAt": "2025-01-24T12:00:00"
  },
  "token": "encrypted_token_string_here",
  "tokenIsEncrypted": true,
  "message": "Registration successful"
}
```

### Login User

**Request:**
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Response:**
```json
{
  "user": {
    "id": 1,
    "firstName": "John",
    "lastName": "Doe",
    "email": "john@example.com",
    "name": "John Doe",
    "emailVerifiedAt": null,
    "createdAt": "2025-01-24T12:00:00",
    "updatedAt": "2025-01-24T12:00:00"
  },
  "token": "encrypted_token_string_here",
  "tokenIsEncrypted": true,
  "message": "Login successful"
}
```

### Get Current User

**Request:**
```bash
curl -X GET http://localhost:8000/api/user \
  -H "Authorization: Bearer {encrypted_token}" \
  -H "TOKEN-ENCRYPTED: true"
```

**Response:**
```json
{
  "id": 1,
  "firstName": "John",
  "lastName": "Doe",
  "email": "john@example.com",
  "name": "John Doe",
  "emailVerifiedAt": null,
  "createdAt": "2025-01-24T12:00:00",
  "updatedAt": "2025-01-24T12:00:00"
}
```

## Token Encryption

This API implements a custom token encryption layer for enhanced security:

1. When a user registers or logs in, a JWT token is generated
2. The JWT is encrypted using AES encryption
3. The encrypted token is sent to the client with `tokenIsEncrypted: true`
4. Client stores the encrypted token
5. On subsequent requests:
   - Client sends encrypted token in `Authorization: Bearer {token}` header
   - Client sends `TOKEN-ENCRYPTED: true` header
   - Server decrypts the token before validation

## Rate Limiting

Rate limits are enforced per IP address (for guests) or per user ID (for authenticated users):

- **API endpoints**: 100 requests per minute
- **Auth endpoints** (`/login`, `/register`): 4 requests per minute

Responses include `X-Rate-Limit-Remaining` header.

## Validation Rules

### Registration
- `firstName`: required, 3-50 characters
- `lastName`: required, 3-50 characters
- `email`: required, valid email, unique
- `password`: required, minimum 8 characters
- `passwordConfirmation`: required, must match password

### Login
- `email`: required, valid email
- `password`: required

## Testing

Run all tests:

```bash
./gradlew test
```

Run with coverage:

```bash
./gradlew test jacocoTestReport
```

Tests use H2 in-memory database for fast execution.

## Project Structure

```
src/
├── main/
│   ├── kotlin/
│   │   └── com.example.auth/
│   │       ├── config/           # Security, JPA configuration
│   │       ├── controller/       # REST controllers
│   │       ├── dto/              # Request/Response DTOs
│   │       ├── exception/        # Custom exceptions
│   │       ├── filter/           # Security filters
│   │       ├── model/            # JPA entities
│   │       ├── repository/       # JPA repositories
│   │       ├── security/         # JWT, encryption services
│   │       ├── service/          # Business logic
│   │       └── AuthApiApplication.kt
│   └── resources/
│       ├── db/migration/         # Flyway migrations
│       ├── application.yml       # Main configuration
│       └── application-test.yml  # Test configuration
└── test/
    └── kotlin/                   # Integration tests
```

## Configuration

Key configuration properties in `application.yml`:

```yaml
spring:
  datasource:
    url: ${DATABASE_URL:jdbc:postgresql://localhost:5432/authdb}
    username: ${DATABASE_USERNAME:postgres}
    password: ${DATABASE_PASSWORD:password}

jwt:
  secret: ${JWT_SECRET:your-secret}
  expiration: 604800000  # 7 days

app:
  encryption:
    key: ${APP_ENCRYPTION_KEY:your-key}

server:
  port: ${SERVER_PORT:8000}
```

## Migration from Laravel

This application is a direct migration from Laravel 11. Key differences:

| Laravel | Spring Boot Kotlin |
|---------|-------------------|
| Eloquent ORM | Spring Data JPA |
| Sanctum tokens | JWT tokens |
| FormRequest validation | Bean Validation (@Valid) |
| Middleware | Servlet Filters |
| Service Container | Dependency Injection |
| PHP Migrations | Flyway SQL Migrations |

## License

MIT License

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Support

For issues and questions, please open an issue on GitHub.
