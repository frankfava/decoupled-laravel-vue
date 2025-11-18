package com.example.auth.dto

import jakarta.validation.constraints.Email
import jakarta.validation.constraints.NotBlank

data class LoginRequest(
    @field:NotBlank(message = "The email field is required.")
    @field:Email(message = "The email field must be a valid email address.")
    val email: String,

    @field:NotBlank(message = "The password field is required.")
    val password: String
)
