package com.example.auth.dto

import com.example.auth.model.User
import java.time.LocalDateTime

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

fun User.toDto(): UserDto {
    return UserDto(
        id = this.id!!,
        firstName = this.firstName,
        lastName = this.lastName,
        email = this.email,
        name = this.name,
        emailVerifiedAt = this.emailVerifiedAt,
        createdAt = this.createdAt,
        updatedAt = this.updatedAt
    )
}
