package com.example.auth.repository

import com.example.auth.model.PersonalAccessToken
import com.example.auth.model.User
import org.springframework.data.jpa.repository.JpaRepository
import org.springframework.stereotype.Repository

@Repository
interface PersonalAccessTokenRepository : JpaRepository<PersonalAccessToken, Long> {
    fun findByToken(token: String): PersonalAccessToken?
    fun deleteByUser(user: User)
}
