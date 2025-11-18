package com.example.auth.controller

import com.example.auth.dto.AuthResponse
import com.example.auth.dto.RegisterRequest
import com.example.auth.dto.toDto
import com.example.auth.security.TokenEncryptionService
import com.example.auth.service.AuthService
import jakarta.validation.Valid
import org.springframework.http.ResponseEntity
import org.springframework.web.bind.annotation.PostMapping
import org.springframework.web.bind.annotation.RequestBody
import org.springframework.web.bind.annotation.RequestMapping
import org.springframework.web.bind.annotation.RestController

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

        return ResponseEntity.ok(
            AuthResponse(
                user = user.toDto(),
                token = encryptedToken,
                tokenIsEncrypted = true,
                message = "Registration successful"
            )
        )
    }
}
