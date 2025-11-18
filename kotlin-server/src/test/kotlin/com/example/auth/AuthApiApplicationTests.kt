package com.example.auth

import com.example.auth.dto.LoginRequest
import com.example.auth.dto.RegisterRequest
import com.example.auth.model.User
import com.example.auth.repository.UserRepository
import com.fasterxml.jackson.databind.ObjectMapper
import org.junit.jupiter.api.BeforeEach
import org.junit.jupiter.api.Test
import org.springframework.beans.factory.annotation.Autowired
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc
import org.springframework.boot.test.context.SpringBootTest
import org.springframework.http.MediaType
import org.springframework.security.crypto.password.PasswordEncoder
import org.springframework.test.context.ActiveProfiles
import org.springframework.test.web.servlet.MockMvc
import org.springframework.test.web.servlet.request.MockMvcRequestBuilders.*
import org.springframework.test.web.servlet.result.MockMvcResultMatchers.*
import org.springframework.transaction.annotation.Transactional

@SpringBootTest
@AutoConfigureMockMvc
@ActiveProfiles("test")
@Transactional
class AuthApiApplicationTests {

    @Autowired
    private lateinit var mockMvc: MockMvc

    @Autowired
    private lateinit var objectMapper: ObjectMapper

    @Autowired
    private lateinit var userRepository: UserRepository

    @Autowired
    private lateinit var passwordEncoder: PasswordEncoder

    @BeforeEach
    fun setup() {
        userRepository.deleteAll()
    }

    @Test
    fun `should ping guest endpoint`() {
        mockMvc.perform(get("/api/ping/guest"))
            .andExpect(status().isOk)
            .andExpect(content().string("pong"))
    }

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
            .andExpect(jsonPath("$.user.firstName").value("John"))
            .andExpect(jsonPath("$.user.lastName").value("Doe"))
            .andExpect(jsonPath("$.token").exists())
            .andExpect(jsonPath("$.tokenIsEncrypted").value(true))
            .andExpect(jsonPath("$.message").value("Registration successful"))
    }

    @Test
    fun `should fail registration with duplicate email`() {
        // Create existing user
        val user = User(
            firstName = "John",
            lastName = "Doe",
            email = "john@example.com",
            password = passwordEncoder.encode("password123")
        )
        userRepository.save(user)

        val request = RegisterRequest(
            firstName = "Jane",
            lastName = "Smith",
            email = "john@example.com",
            password = "password123",
            passwordConfirmation = "password123"
        )

        mockMvc.perform(
            post("/api/register")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isUnprocessableEntity)
            .andExpect(jsonPath("$.errors.email").exists())
    }

    @Test
    fun `should fail registration with password mismatch`() {
        val request = RegisterRequest(
            firstName = "John",
            lastName = "Doe",
            email = "john@example.com",
            password = "password123",
            passwordConfirmation = "differentpassword"
        )

        mockMvc.perform(
            post("/api/register")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isUnprocessableEntity)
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
            .andExpect(jsonPath("$.tokenIsEncrypted").value(true))
            .andExpect(jsonPath("$.message").value("Login successful"))
    }

    @Test
    fun `should fail login with invalid credentials`() {
        val request = LoginRequest(
            email = "nonexistent@example.com",
            password = "wrongpassword"
        )

        mockMvc.perform(
            post("/api/login")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isUnauthorized)
    }

    @Test
    fun `should fail validation for missing fields`() {
        val request = mapOf<String, String>()

        mockMvc.perform(
            post("/api/register")
                .contentType(MediaType.APPLICATION_JSON)
                .content(objectMapper.writeValueAsString(request))
        )
            .andExpect(status().isUnprocessableEntity)
            .andExpect(jsonPath("$.errors").exists())
    }
}
