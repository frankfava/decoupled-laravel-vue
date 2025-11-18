package com.example.auth.service

import com.example.auth.dto.RegisterRequest
import com.example.auth.exception.DuplicateEmailException
import com.example.auth.exception.InvalidCredentialsException
import com.example.auth.exception.PasswordMismatchException
import com.example.auth.model.PersonalAccessToken
import com.example.auth.model.User
import com.example.auth.repository.PersonalAccessTokenRepository
import com.example.auth.repository.UserRepository
import com.example.auth.security.JwtService
import com.example.auth.security.TokenEncryptionService
import org.springframework.security.crypto.password.PasswordEncoder
import org.springframework.stereotype.Service
import org.springframework.transaction.annotation.Transactional
import java.time.LocalDateTime

@Service
class AuthService(
    private val userRepository: UserRepository,
    private val tokenRepository: PersonalAccessTokenRepository,
    private val passwordEncoder: PasswordEncoder,
    private val jwtService: JwtService,
    private val tokenEncryptionService: TokenEncryptionService
) {

    @Transactional
    fun register(request: RegisterRequest): Pair<User, String> {
        // Validate passwords match
        if (!request.isPasswordsMatch()) {
            throw PasswordMismatchException()
        }

        // Check if email already exists
        if (userRepository.existsByEmail(request.email)) {
            throw DuplicateEmailException()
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
            token = tokenEncryptionService.hashToken(token),
            expiresAt = LocalDateTime.now().plusMinutes(10080) // 7 days
        )
        tokenRepository.save(personalAccessToken)

        return Pair(savedUser, token)
    }

    @Transactional
    fun login(email: String, password: String): Pair<User, String> {
        val user = userRepository.findByEmail(email)
            ?: throw InvalidCredentialsException()

        if (!passwordEncoder.matches(password, user.password)) {
            throw InvalidCredentialsException()
        }

        // Generate token
        val token = jwtService.generateToken(user)

        // Save token to database
        val personalAccessToken = PersonalAccessToken(
            user = user,
            name = "auth-token",
            token = tokenEncryptionService.hashToken(token),
            expiresAt = LocalDateTime.now().plusMinutes(10080) // 7 days
        )
        tokenRepository.save(personalAccessToken)

        return Pair(user, token)
    }

    @Transactional
    fun logout(user: User) {
        tokenRepository.deleteByUser(user)
    }
}
