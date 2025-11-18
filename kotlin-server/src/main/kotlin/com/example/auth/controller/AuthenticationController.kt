package com.example.auth.controller

import com.example.auth.dto.AuthResponse
import com.example.auth.dto.LoginRequest
import com.example.auth.dto.UserDto
import com.example.auth.dto.toDto
import com.example.auth.model.User
import com.example.auth.security.TokenEncryptionService
import com.example.auth.service.AuthService
import jakarta.validation.Valid
import org.springframework.http.ResponseEntity
import org.springframework.security.core.annotation.AuthenticationPrincipal
import org.springframework.web.bind.annotation.*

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

        return ResponseEntity.ok(
            AuthResponse(
                user = user.toDto(),
                token = encryptedToken,
                tokenIsEncrypted = true,
                message = "Login successful"
            )
        )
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
