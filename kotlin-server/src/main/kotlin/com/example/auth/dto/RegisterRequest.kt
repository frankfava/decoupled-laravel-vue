package com.example.auth.dto

import jakarta.validation.constraints.Email
import jakarta.validation.constraints.NotBlank
import jakarta.validation.constraints.Size

data class RegisterRequest(
    @field:NotBlank(message = "The first name field is required.")
    @field:Size(min = 3, max = 50, message = "The first name field must be between 3 and 50 characters.")
    val firstName: String,

    @field:NotBlank(message = "The last name field is required.")
    @field:Size(min = 3, max = 50, message = "The last name field must be between 3 and 50 characters.")
    val lastName: String,

    @field:NotBlank(message = "The email field is required.")
    @field:Email(message = "The email field must be a valid email address.")
    val email: String,

    @field:NotBlank(message = "The password field is required.")
    @field:Size(min = 8, message = "The password field must be at least 8 characters.")
    val password: String,

    @field:NotBlank(message = "The password confirmation field is required.")
    val passwordConfirmation: String
) {
    fun isPasswordsMatch(): Boolean = password == passwordConfirmation
}
