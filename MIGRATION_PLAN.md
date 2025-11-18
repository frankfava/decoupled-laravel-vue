# Laravel to Kotlin Spring Boot Migration Plan

## Overview

This document outlines the plan to migrate the Laravel 11 authentication API to Kotlin Spring Boot. The current application is a minimal, authentication-focused API that serves a Vue 3 SPA.

## Current Architecture

### Laravel Stack
- **Framework**: Laravel 11
- **Authentication**: Laravel Sanctum (token-based)
- **Database**: MySQL/PostgreSQL with Eloquent ORM
- **Validation**: Laravel Request Validation
- **Security Feature**: Custom token encryption layer
- **API Style**: RESTful JSON API

### Core Features
1. User registration with validation
2. User login with encrypted token generation
3. Token-based API authentication
4. User logout (token revocation)
5. Rate limiting (100/min API, 4/min auth)
6. Custom token encryption/decryption middleware

## Target Architecture

### Spring Boot Stack
- **Framework**: Spring Boot 3.2+
- **Language**: Kotlin 1.9+
- **Build Tool**: Gradle with Kotlin DSL
- **Authentication**: Spring Security + JWT
- **Database**: PostgreSQL with Spring Data JPA
- **Validation**: Bean Validation (Jakarta Validation)
- **Security Feature**: Custom token encryption filter
- **API Style**: RESTful JSON API

### Key Libraries
```kotlin
- spring-boot-starter-web
- spring-boot-starter-security
- spring-boot-starter-data-jpa
- spring-boot-starter-validation
- jjwt-api (JWT tokens)
- bucket4j-core (rate limiting)
- flyway-core (database migrations)
- spring-boot-starter-test
- mockk (Kotlin mocking)
```

---

## Migration Plan by Component

### 1. Project Setup

**Actions:**
1. Initialize Spring Boot project using Spring Initializr
2. Configure Gradle with Kotlin DSL
3. Set up project structure:
   ```
   src/
   ├── main/
   │   ├── kotlin/
   │   │   └── com.example.auth/
   │   │       ├── config/           # Security, CORS, etc.
   │   │       ├── controller/       # REST controllers
   │   │       ├── service/          # Business logic
   │   │       ├── repository/       # JPA repositories
   │   │       ├── model/            # JPA entities
   │   │       ├── dto/              # Request/Response DTOs
   │   │       ├── security/         # JWT, filters, etc.
   │   │       ├── exception/        # Custom exceptions
   │   │       └── util/             # Utilities
   │   └── resources/
   │       ├── db/migration/         # Flyway migrations
   │       └── application.yml       # Configuration
   └── test/
       └── kotlin/                   # Test files
   ```

**Laravel → Spring Boot Mapping:**
- `app/Models/` → `model/` (JPA entities)
- `app/Http/Controllers/` → `controller/`
- `app/Http/Middleware/` → `security/filter/`
- `database/migrations/` → `resources/db/migration/`
- `config/` → `application.yml` + `@Configuration` classes
- `tests/` → `test/kotlin/`

---

### 2. Database Layer

#### 2.1 Entities

**User Entity** (maps to Laravel User model):
```kotlin
@Entity
@Table(name = "users")
data class User(
    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    val id: Long? = null,

    @Column(name = "first_name")
    var firstName: String,

    @Column(name = "last_name")
    var lastName: String,

    @Column(unique = true, nullable = false)
    var email: String,

    @Column(name = "email_verified_at")
    var emailVerifiedAt: LocalDateTime? = null,

    @Column(nullable = false)
    var password: String,

    @Column(name = "remember_token")
    var rememberToken: String? = null,

    @CreatedDate
    @Column(name = "created_at", nullable = false, updatable = false)
    var createdAt: LocalDateTime = LocalDateTime.now(),

    @LastModifiedDate
    @Column(name = "updated_at", nullable = false)
    var updatedAt: LocalDateTime = LocalDateTime.now(),

    @OneToMany(mappedBy = "user", cascade = [CascadeType.ALL], orphanRemoval = true)
    var tokens: MutableList<PersonalAccessToken> = mutableListOf()
) {
    @get:JsonIgnore
    val name: String
        get() = "$firstName $lastName"
}
```

**PersonalAccessToken Entity** (maps to Laravel Sanctum tokens):
```kotlin
@Entity
@Table(name = "personal_access_tokens")
data class PersonalAccessToken(
    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    val id: Long? = null,

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "tokenable_id")
    var user: User,

    @Column(name = "tokenable_type")
    var tokenableType: String = "User",

    @Column(nullable = false)
    var name: String,

    @Column(unique = true, nullable = false, length = 64)
    var token: String,

    @Column(columnDefinition = "TEXT")
    var abilities: String? = null,

    @Column(name = "last_used_at")
    var lastUsedAt: LocalDateTime? = null,

    @Column(name = "expires_at")
    var expiresAt: LocalDateTime? = null,

    @CreatedDate
    @Column(name = "created_at")
    var createdAt: LocalDateTime = LocalDateTime.now(),

    @LastModifiedDate
    @Column(name = "updated_at")
    var updatedAt: LocalDateTime = LocalDateTime.now()
)
```

#### 2.2 Repositories

```kotlin
interface UserRepository : JpaRepository<User, Long> {
    fun findByEmail(email: String): User?
    fun existsByEmail(email: String): Boolean
}

interface PersonalAccessTokenRepository : JpaRepository<PersonalAccessToken, Long> {
    fun findByToken(token: String): PersonalAccessToken?
    fun deleteByUser(user: User)
}
```

#### 2.3 Flyway Migrations

Convert Laravel migrations to Flyway SQL:
- `V1__create_users_table.sql`
- `V2__create_personal_access_tokens_table.sql`
- `V3__create_cache_and_sessions_tables.sql` (if needed)

---

### 3. Authentication & Security

#### 3.1 JWT Service

Replace Laravel Sanctum with JWT:

```kotlin
@Service
class JwtService(
    @Value("\${jwt.secret}") private val secret: String,
    @Value("\${jwt.expiration}") private val expiration: Long
) {
    fun generateToken(user: User): String {
        val now = Date()
        val expiryDate = Date(now.time + expiration)

        return Jwts.builder()
            .setSubject(user.id.toString())
            .claim("email", user.email)
            .setIssuedAt(now)
            .setExpiration(expiryDate)
            .signWith(SignatureAlgorithm.HS512, secret)
            .compact()
    }

    fun validateToken(token: String): Boolean {
        try {
            Jwts.parser().setSigningKey(secret).parseClaimsJws(token)
            return true
        } catch (e: Exception) {
            return false
        }
    }

    fun getUserIdFromToken(token: String): Long {
        val claims = Jwts.parser()
            .setSigningKey(secret)
            .parseClaimsJws(token)
            .body
        return claims.subject.toLong()
    }
}
```

#### 3.2 Token Encryption Service

Replicate Laravel's `DecryptToken` middleware:

```kotlin
@Service
class TokenEncryptionService(
    @Value("\${app.encryption.key}") private val encryptionKey: String
) {
    private val cipher = Cipher.getInstance("AES/CBC/PKCS5Padding")

    fun encrypt(token: String): String {
        // Implementation similar to Laravel's Crypt::encryptString()
        val secretKey = SecretKeySpec(encryptionKey.toByteArray(), "AES")
        cipher.init(Cipher.ENCRYPT_MODE, secretKey)
        val encrypted = cipher.doFinal(token.toByteArray())
        return Base64.getEncoder().encodeToString(encrypted)
    }

    fun decrypt(encryptedToken: String): String {
        // Implementation similar to Laravel's Crypt::decryptString()
        val secretKey = SecretKeySpec(encryptionKey.toByteArray(), "AES")
        cipher.init(Cipher.DECRYPT_MODE, secretKey)
        val decoded = Base64.getDecoder().decode(encryptedToken)
        val decrypted = cipher.doFinal(decoded)
        return String(decrypted)
    }
}
```

#### 3.3 Token Decryption Filter

Replicate Laravel's `DecryptToken` middleware:

```kotlin
@Component
class TokenDecryptionFilter(
    private val tokenEncryptionService: TokenEncryptionService
) : OncePerRequestFilter() {

    override fun doFilterInternal(
        request: HttpServletRequest,
        response: HttpServletResponse,
        filterChain: FilterChain
    ) {
        val authHeader = request.getHeader("Authorization")
        val isEncrypted = request.getHeader("TOKEN-ENCRYPTED")?.toBoolean() ?: false

        if (authHeader != null && isEncrypted && authHeader.startsWith("Bearer ")) {
            try {
                val encryptedToken = authHeader.substring(7)
                val decryptedToken = tokenEncryptionService.decrypt(encryptedToken)

                // Wrap request with decrypted token
                val wrappedRequest = object : HttpServletRequestWrapper(request) {
                    override fun getHeader(name: String): String? {
                        return if (name.equals("Authorization", ignoreCase = true)) {
                            "Bearer $decryptedToken"
                        } else {
                            super.getHeader(name)
                        }
                    }
                }

                filterChain.doFilter(wrappedRequest, response)
                return
            } catch (e: Exception) {
                response.sendError(HttpServletResponse.SC_UNAUTHORIZED, "Invalid encrypted token")
                return
            }
        }

        filterChain.doFilter(request, response)
    }
}
```

#### 3.4 JWT Authentication Filter

```kotlin
@Component
class JwtAuthenticationFilter(
    private val jwtService: JwtService,
    private val userRepository: UserRepository
) : OncePerRequestFilter() {

    override fun doFilterInternal(
        request: HttpServletRequest,
        response: HttpServletResponse,
        filterChain: FilterChain
    ) {
        try {
            val jwt = getJwtFromRequest(request)

            if (jwt != null && jwtService.validateToken(jwt)) {
                val userId = jwtService.getUserIdFromToken(jwt)
                val user = userRepository.findById(userId).orElse(null)

                if (user != null) {
                    val authentication = UsernamePasswordAuthenticationToken(
                        user, null, emptyList()
                    )
                    SecurityContextHolder.getContext().authentication = authentication
                }
            }
        } catch (e: Exception) {
            // Log exception
        }

        filterChain.doFilter(request, response)
    }

    private fun getJwtFromRequest(request: HttpServletRequest): String? {
        val bearerToken = request.getHeader("Authorization")
        return if (bearerToken != null && bearerToken.startsWith("Bearer ")) {
            bearerToken.substring(7)
        } else null
    }
}
```

#### 3.5 Security Configuration

```kotlin
@Configuration
@EnableWebSecurity
@EnableMethodSecurity
class SecurityConfig(
    private val jwtAuthenticationFilter: JwtAuthenticationFilter,
    private val tokenDecryptionFilter: TokenDecryptionFilter
) {

    @Bean
    fun securityFilterChain(http: HttpSecurity): SecurityFilterChain {
        http
            .csrf { it.disable() }
            .cors { it.configurationSource(corsConfigurationSource()) }
            .sessionManagement { it.sessionCreationPolicy(SessionCreationPolicy.STATELESS) }
            .authorizeHttpRequests { auth ->
                auth
                    .requestMatchers("/api/ping/guest", "/api/login", "/api/register").permitAll()
                    .requestMatchers("/api/**").authenticated()
                    .anyRequest().permitAll()
            }
            .addFilterBefore(tokenDecryptionFilter, UsernamePasswordAuthenticationFilter::class.java)
            .addFilterBefore(jwtAuthenticationFilter, UsernamePasswordAuthenticationFilter::class.java)

        return http.build()
    }

    @Bean
    fun passwordEncoder(): PasswordEncoder = BCryptPasswordEncoder()

    @Bean
    fun corsConfigurationSource(): CorsConfigurationSource {
        val configuration = CorsConfiguration()
        configuration.allowedOrigins = listOf("*")
        configuration.allowedMethods = listOf("*")
        configuration.allowedHeaders = listOf("*")
        configuration.allowCredentials = true

        val source = UrlBasedCorsConfigurationSource()
        source.registerCorsConfiguration("/api/**", configuration)
        return source
    }
}
```

---

### 4. Controllers & Endpoints

#### 4.1 DTOs (Data Transfer Objects)

**LoginRequest:**
```kotlin
data class LoginRequest(
    @field:NotBlank(message = "Email is required")
    @field:Email(message = "Email must be valid")
    val email: String,

    @field:NotBlank(message = "Password is required")
    val password: String
)
```

**RegisterRequest:**
```kotlin
data class RegisterRequest(
    @field:NotBlank(message = "First name is required")
    @field:Size(min = 3, max = 50, message = "First name must be between 3 and 50 characters")
    val firstName: String,

    @field:NotBlank(message = "Last name is required")
    @field:Size(min = 3, max = 50, message = "Last name must be between 3 and 50 characters")
    val lastName: String,

    @field:NotBlank(message = "Email is required")
    @field:Email(message = "Email must be valid")
    val email: String,

    @field:NotBlank(message = "Password is required")
    @field:Size(min = 8, message = "Password must be at least 8 characters")
    val password: String,

    @field:NotBlank(message = "Password confirmation is required")
    val passwordConfirmation: String
) {
    @AssertTrue(message = "Passwords must match")
    fun isPasswordsMatch() = password == passwordConfirmation
}
```

**AuthResponse:**
```kotlin
data class AuthResponse(
    val user: UserDto,
    val token: String,
    val tokenIsEncrypted: Boolean,
    val message: String
)

data class UserDto(
    val id: Long,
    val firstName: String,
    val lastName: String,
    val email: String,
    val name: String,
    val emailVerifiedAt: LocalDateTime?,
    val createdAt: LocalDateTime,
    val updatedAt: LocalDateTime
)
```

#### 4.2 AuthenticationController

```kotlin
@RestController
@RequestMapping("/api")
class AuthenticationController(
    private val authService: AuthService,
    private val tokenEncryptionService: TokenEncryptionService
) {

    @PostMapping("/login")
    fun login(@Valid @RequestBody request: LoginRequest): ResponseEntity<AuthResponse> {
        val (user, token) = authService.login(request.email, request.password)
        val encryptedToken = tokenEncryptionService.encrypt(token)

        return ResponseEntity.ok(AuthResponse(
            user = user.toDto(),
            token = encryptedToken,
            tokenIsEncrypted = true,
            message = "Login successful"
        ))
    }

    @GetMapping("/user")
    fun getCurrentUser(@AuthenticationPrincipal user: User): ResponseEntity<UserDto> {
        return ResponseEntity.ok(user.toDto())
    }

    @DeleteMapping("/logout")
    fun logout(@AuthenticationPrincipal user: User): ResponseEntity<Void> {
        authService.logout(user)
        return ResponseEntity.noContent().build()
    }
}
```

#### 4.3 RegistrationController

```kotlin
@RestController
@RequestMapping("/api")
class RegistrationController(
    private val authService: AuthService,
    private val tokenEncryptionService: TokenEncryptionService
) {

    @PostMapping("/register")
    fun register(@Valid @RequestBody request: RegisterRequest): ResponseEntity<AuthResponse> {
        val (user, token) = authService.register(request)
        val encryptedToken = tokenEncryptionService.encrypt(token)

        return ResponseEntity.ok(AuthResponse(
            user = user.toDto(),
            token = encryptedToken,
            tokenIsEncrypted = true,
            message = "Registration successful"
        ))
    }
}
```

#### 4.4 Health Check Controller

```kotlin
@RestController
@RequestMapping("/api/ping")
class PingController {

    @GetMapping("/guest")
    fun guestPing(): String = "pong"

    @GetMapping("/auth")
    fun authPing(): String = "pong"
}
```

---

### 5. Service Layer

#### 5.1 AuthService

```kotlin
@Service
class AuthService(
    private val userRepository: UserRepository,
    private val tokenRepository: PersonalAccessTokenRepository,
    private val passwordEncoder: PasswordEncoder,
    private val jwtService: JwtService
) {

    fun register(request: RegisterRequest): Pair<User, String> {
        // Check if email already exists
        if (userRepository.existsByEmail(request.email)) {
            throw DuplicateEmailException("Email already registered")
        }

        // Create user
        val user = User(
            firstName = request.firstName,
            lastName = request.lastName,
            email = request.email,
            password = passwordEncoder.encode(request.password)
        )
        val savedUser = userRepository.save(user)

        // Generate token
        val token = jwtService.generateToken(savedUser)

        // Save token to database
        val personalAccessToken = PersonalAccessToken(
            user = savedUser,
            name = "auth-token",
            token = hashToken(token),
            expiresAt = LocalDateTime.now().plusMinutes(10080) // 7 days
        )
        tokenRepository.save(personalAccessToken)

        return Pair(savedUser, token)
    }

    fun login(email: String, password: String): Pair<User, String> {
        val user = userRepository.findByEmail(email)
            ?: throw InvalidCredentialsException("Invalid credentials")

        if (!passwordEncoder.matches(password, user.password)) {
            throw InvalidCredentialsException("Invalid credentials")
        }

        // Generate token
        val token = jwtService.generateToken(user)

        // Save token to database
        val personalAccessToken = PersonalAccessToken(
            user = user,
            name = "auth-token",
            token = hashToken(token),
            expiresAt = LocalDateTime.now().plusMinutes(10080) // 7 days
        )
        tokenRepository.save(personalAccessToken)

        return Pair(user, token)
    }

    fun logout(user: User) {
        tokenRepository.deleteByUser(user)
    }

    private fun hashToken(token: String): String {
        return MessageDigest.getInstance("SHA-256")
            .digest(token.toByteArray())
            .joinToString("") { "%02x".format(it) }
    }
}
```

---

### 6. Rate Limiting

#### 6.1 Rate Limiting Filter

Using Bucket4j:

```kotlin
@Component
class RateLimitingFilter : OncePerRequestFilter() {

    private val apiCache = ConcurrentHashMap<String, Bucket>()
    private val authCache = ConcurrentHashMap<String, Bucket>()

    override fun doFilterInternal(
        request: HttpServletRequest,
        response: HttpServletResponse,
        filterChain: FilterChain
    ) {
        val key = getClientKey(request)
        val isAuthEndpoint = request.requestURI.matches(Regex(".*/api/(login|register)"))

        val bucket = if (isAuthEndpoint) {
            resolveAuthBucket(key)
        } else {
            resolveApiBucket(key)
        }

        val probe = bucket.tryConsumeAndReturnRemaining(1)

        if (probe.isConsumed) {
            response.addHeader("X-Rate-Limit-Remaining", probe.remainingTokens.toString())
            filterChain.doFilter(request, response)
        } else {
            response.status = 429
            response.contentType = "application/json"
            response.writer.write("""{"message": "Too many requests"}""")
        }
    }

    private fun resolveApiBucket(key: String): Bucket {
        return apiCache.computeIfAbsent(key) {
            Bucket.builder()
                .addLimit(Bandwidth.simple(100, Duration.ofMinutes(1)))
                .build()
        }
    }

    private fun resolveAuthBucket(key: String): Bucket {
        return authCache.computeIfAbsent(key) {
            Bucket.builder()
                .addLimit(Bandwidth.simple(4, Duration.ofMinutes(1)))
                .build()
        }
    }

    private fun getClientKey(request: HttpServletRequest): String {
        val principal = SecurityContextHolder.getContext().authentication?.principal
        return if (principal is User) {
            "user-${principal.id}"
        } else {
            request.remoteAddr
        }
    }
}
```

---

### 7. Exception Handling

#### 7.1 Custom Exceptions

```kotlin
class InvalidCredentialsException(message: String) : RuntimeException(message)
class DuplicateEmailException(message: String) : RuntimeException(message)
class TokenDecryptionException(message: String) : RuntimeException(message)
```

#### 7.2 Global Exception Handler

```kotlin
@RestControllerAdvice
class GlobalExceptionHandler {

    @ExceptionHandler(MethodArgumentNotValidException::class)
    fun handleValidationExceptions(ex: MethodArgumentNotValidException): ResponseEntity<ErrorResponse> {
        val errors = ex.bindingResult.fieldErrors.associate {
            it.field to (it.defaultMessage ?: "Invalid value")
        }

        return ResponseEntity
            .status(HttpStatus.UNPROCESSABLE_ENTITY)
            .body(ErrorResponse(
                message = "Validation failed",
                errors = errors
            ))
    }

    @ExceptionHandler(InvalidCredentialsException::class)
    fun handleInvalidCredentials(ex: InvalidCredentialsException): ResponseEntity<ErrorResponse> {
        return ResponseEntity
            .status(HttpStatus.UNAUTHORIZED)
            .body(ErrorResponse(message = ex.message ?: "Invalid credentials"))
    }

    @ExceptionHandler(DuplicateEmailException::class)
    fun handleDuplicateEmail(ex: DuplicateEmailException): ResponseEntity<ErrorResponse> {
        return ResponseEntity
            .status(HttpStatus.UNPROCESSABLE_ENTITY)
            .body(ErrorResponse(
                message = "Validation failed",
                errors = mapOf("email" to (ex.message ?: "Email already exists"))
            ))
    }

    @ExceptionHandler(Exception::class)
    fun handleGenericException(ex: Exception): ResponseEntity<ErrorResponse> {
        return ResponseEntity
            .status(HttpStatus.INTERNAL_SERVER_ERROR)
            .body(ErrorResponse(message = "Internal server error"))
    }
}

data class ErrorResponse(
    val message: String,
    val errors: Map<String, String>? = null
)
```

---

### 8. Configuration

#### 8.1 application.yml

```yaml
spring:
  application:
    name: auth-api

  datasource:
    url: ${DATABASE_URL:jdbc:postgresql://localhost:5432/authdb}
    username: ${DATABASE_USERNAME:postgres}
    password: ${DATABASE_PASSWORD:password}
    driver-class-name: org.postgresql.Driver

  jpa:
    hibernate:
      ddl-auto: validate
    show-sql: false
    properties:
      hibernate:
        dialect: org.hibernate.dialect.PostgreSQLDialect
        format_sql: true

  flyway:
    enabled: true
    locations: classpath:db/migration
    baseline-on-migrate: true

jwt:
  secret: ${JWT_SECRET:your-256-bit-secret-key-here}
  expiration: 604800000  # 7 days in milliseconds

app:
  encryption:
    key: ${APP_ENCRYPTION_KEY:your-encryption-key-here}

server:
  port: 8000
  servlet:
    context-path: /

logging:
  level:
    root: INFO
    com.example.auth: DEBUG
```

---

### 9. Testing

#### 9.1 Test Configuration

```kotlin
@SpringBootTest(webEnvironment = SpringBootTest.WebEnvironment.RANDOM_PORT)
@AutoConfigureMockMvc
@ActiveProfiles("test")
@Transactional
class AuthenticationControllerTest {

    @Autowired
    private lateinit var mockMvc: MockMvc

    @Autowired
    private lateinit var objectMapper: ObjectMapper

    @Autowired
    private lateinit var userRepository: UserRepository

    @Autowired
    private lateinit var passwordEncoder: PasswordEncoder

    @Test
    fun `should register user successfully`() {
        val request = RegisterRequest(
            firstName = "John",
            lastName = "Doe",
            email = "john@example.com",
            password = "password123",
            passwordConfirmation = "password123"
        )

        mockMvc.perform(
            post("/api/register")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isOk)
            .andExpect(jsonPath("$.user.email").value("john@example.com"))
            .andExpect(jsonPath("$.token").exists())
            .andExpect(jsonPath("$.tokenIsEncrypted").value(true))
    }

    @Test
    fun `should login user successfully`() {
        // Create user
        val user = User(
            firstName = "John",
            lastName = "Doe",
            email = "john@example.com",
            password = passwordEncoder.encode("password123")
        )
        userRepository.save(user)

        val request = LoginRequest(
            email = "john@example.com",
            password = "password123"
        )

        mockMvc.perform(
            post("/api/login")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isOk)
            .andExpect(jsonPath("$.user.email").value("john@example.com"))
            .andExpect(jsonPath("$.token").exists())
    }

    // Additional tests for validation, rate limiting, etc.
}
```

---

### 10. Build Configuration

#### 10.1 build.gradle.kts

```kotlin
import org.jetbrains.kotlin.gradle.tasks.KotlinCompile

plugins {
    id("org.springframework.boot") version "3.2.0"
    id("io.spring.dependency-management") version "1.1.4"
    kotlin("jvm") version "1.9.21"
    kotlin("plugin.spring") version "1.9.21"
    kotlin("plugin.jpa") version "1.9.21"
}

group = "com.example"
version = "0.0.1-SNAPSHOT"

java {
    sourceCompatibility = JavaVersion.VERSION_17
}

repositories {
    mavenCentral()
}

dependencies {
    // Spring Boot
    implementation("org.springframework.boot:spring-boot-starter-web")
    implementation("org.springframework.boot:spring-boot-starter-security")
    implementation("org.springframework.boot:spring-boot-starter-data-jpa")
    implementation("org.springframework.boot:spring-boot-starter-validation")

    // Kotlin
    implementation("org.jetbrains.kotlin:kotlin-reflect")
    implementation("org.jetbrains.kotlin:kotlin-stdlib-jdk8")
    implementation("com.fasterxml.jackson.module:jackson-module-kotlin")

    // JWT
    implementation("io.jsonwebtoken:jjwt-api:0.11.5")
    runtimeOnly("io.jsonwebtoken:jjwt-impl:0.11.5")
    runtimeOnly("io.jsonwebtoken:jjwt-jackson:0.11.5")

    // Rate Limiting
    implementation("com.github.vladimir-bukhtoyarov:bucket4j-core:7.6.0")

    // Database
    implementation("org.postgresql:postgresql")
    implementation("org.flywaydb:flyway-core")

    // Development
    developmentOnly("org.springframework.boot:spring-boot-devtools")

    // Testing
    testImplementation("org.springframework.boot:spring-boot-starter-test")
    testImplementation("org.springframework.security:spring-security-test")
    testImplementation("io.mockk:mockk:1.13.8")
    testImplementation("com.ninja-squad:springmockk:4.0.2")
}

tasks.withType<KotlinCompile> {
    kotlinOptions {
        freeCompilerArgs += "-Xjsr305=strict"
        jvmTarget = "17"
    }
}

tasks.withType<Test> {
    useJUnitPlatform()
}
```

---

## Component Mapping Reference

| Laravel Component | Spring Boot Equivalent | Notes |
|-------------------|------------------------|-------|
| Eloquent Model | JPA Entity (@Entity) | Add @Entity, @Table, @Column annotations |
| Sanctum Token | JWT + PersonalAccessToken Entity | Combine JWT for validation + DB for tracking |
| Route::post() | @PostMapping | In @RestController classes |
| Request Validation | @Valid + Bean Validation | Use @NotBlank, @Email, @Size annotations |
| Middleware | Filter (OncePerRequestFilter) | Implement doFilterInternal() |
| Service Provider | @Configuration + @Bean | Spring's dependency injection |
| FormRequest | DTO with validation annotations | Create data classes with validation |
| Response | ResponseEntity<T> | Wrap responses in ResponseEntity |
| Eloquent Relationships | JPA Relationships | @OneToMany, @ManyToOne, etc. |
| Migration | Flyway Migration | Create V{version}__{description}.sql files |
| Artisan Command | @Component implementing CommandLineRunner | For CLI commands |
| .env | application.yml | Configuration properties |
| Rate Limiting | Bucket4j Filter | Custom filter with Bucket4j |
| CORS | CorsConfiguration | Configure in SecurityConfig |
| Exception Handler | @RestControllerAdvice | Global exception handling |

---

## Migration Checklist

### Phase 1: Foundation
- [ ] Initialize Spring Boot project with Gradle
- [ ] Set up project structure
- [ ] Configure dependencies in build.gradle.kts
- [ ] Create application.yml configuration
- [ ] Set up PostgreSQL database
- [ ] Create Flyway migrations

### Phase 2: Data Layer
- [ ] Create User entity
- [ ] Create PersonalAccessToken entity
- [ ] Create UserRepository
- [ ] Create PersonalAccessTokenRepository
- [ ] Test database connectivity

### Phase 3: Security
- [ ] Implement JwtService
- [ ] Implement TokenEncryptionService
- [ ] Create TokenDecryptionFilter
- [ ] Create JwtAuthenticationFilter
- [ ] Configure Spring Security
- [ ] Test authentication flow

### Phase 4: Business Logic
- [ ] Create DTOs (LoginRequest, RegisterRequest, AuthResponse)
- [ ] Implement AuthService
- [ ] Create custom exceptions
- [ ] Implement GlobalExceptionHandler

### Phase 5: API Layer
- [ ] Create AuthenticationController
- [ ] Create RegistrationController
- [ ] Create PingController
- [ ] Configure CORS
- [ ] Test all endpoints

### Phase 6: Rate Limiting
- [ ] Implement RateLimitingFilter
- [ ] Configure rate limits
- [ ] Test rate limiting

### Phase 7: Testing
- [ ] Set up test configuration
- [ ] Write integration tests for registration
- [ ] Write integration tests for login
- [ ] Write integration tests for authentication
- [ ] Write integration tests for rate limiting
- [ ] Write unit tests for services

### Phase 8: Frontend Integration
- [ ] Update Vue client axios configuration
- [ ] Update API base URL
- [ ] Test login flow
- [ ] Test registration flow
- [ ] Test authenticated requests
- [ ] Test logout flow

### Phase 9: Documentation & Deployment
- [ ] Add SpringDoc OpenAPI
- [ ] Document API endpoints
- [ ] Create deployment documentation
- [ ] Set up environment variables
- [ ] Create Docker configuration (optional)

---

## Key Differences & Considerations

### 1. Token Storage
- **Laravel**: Sanctum stores hashed tokens in database, sends plain token to client
- **Spring Boot**: JWT is stateless (signed, not stored), optionally store hashed JWT for tracking

### 2. Password Hashing
- **Laravel**: Uses bcrypt with automatic cost
- **Spring Boot**: BCryptPasswordEncoder (same algorithm)

### 3. Validation
- **Laravel**: FormRequest classes with rules array
- **Spring Boot**: Bean Validation annotations on DTOs

### 4. Token Encryption
- **Laravel**: Uses APP_KEY for symmetric encryption
- **Spring Boot**: Implement equivalent using AES encryption with secret key

### 5. Database Migrations
- **Laravel**: PHP-based migrations with Schema builder
- **Spring Boot**: SQL-based Flyway migrations

### 6. Dependency Injection
- **Laravel**: Service container with automatic resolution
- **Spring Boot**: Constructor injection with @Autowired (automatic in Kotlin)

### 7. Configuration
- **Laravel**: .env file + config files
- **Spring Boot**: application.yml with Spring profiles

### 8. Testing
- **Laravel**: PHPUnit with RefreshDatabase trait
- **Spring Boot**: JUnit 5 with @DataJpaTest, MockMvc

---

## Timeline Estimate

| Phase | Estimated Time | Complexity |
|-------|----------------|------------|
| Phase 1: Foundation | 2-4 hours | Low |
| Phase 2: Data Layer | 2-3 hours | Low |
| Phase 3: Security | 6-8 hours | High |
| Phase 4: Business Logic | 3-4 hours | Medium |
| Phase 5: API Layer | 2-3 hours | Low |
| Phase 6: Rate Limiting | 2-3 hours | Medium |
| Phase 7: Testing | 4-6 hours | Medium |
| Phase 8: Frontend Integration | 2-3 hours | Low |
| Phase 9: Documentation | 1-2 hours | Low |
| **Total** | **24-36 hours** | - |

---

## Success Criteria

The migration is complete when:

1. ✅ All API endpoints return identical responses to Laravel version
2. ✅ Token encryption/decryption works identically
3. ✅ Authentication flow is identical (register → token → authenticated request)
4. ✅ Rate limiting enforces same limits (100/min API, 4/min auth)
5. ✅ Validation errors match Laravel's format
6. ✅ Frontend works without changes (except API base URL)
7. ✅ All tests pass with equivalent coverage
8. ✅ Database schema is identical

---

## Next Steps

1. Review this plan and adjust as needed
2. Set up development environment
3. Begin with Phase 1: Foundation
4. Iterate through phases sequentially
5. Test continuously
6. Update documentation

---

## Resources

- [Spring Boot Documentation](https://spring.io/projects/spring-boot)
- [Spring Security Documentation](https://spring.io/projects/spring-security)
- [Kotlin Documentation](https://kotlinlang.org/docs/home.html)
- [JWT.io](https://jwt.io/)
- [Bucket4j Documentation](https://bucket4j.com/)
- [Flyway Documentation](https://flywaydb.org/documentation/)

---

**Document Version**: 1.0
**Last Updated**: 2025-11-18
**Status**: Ready for Implementation
