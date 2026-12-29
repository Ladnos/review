<?php

return [
    'title' => 'Код-ревью: сервис на Gin и GORM',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://gin-gonic.com/en/docs/',
    'lesson' => 'go-web/01-routers#Gin',
    'q' => <<<'MD'
```go
func Auth() gin.HandlerFunc {
	return func(c *gin.Context) {
		if c.GetHeader("X-Token") != os.Getenv("TOKEN") {
			c.JSON(401, gin.H{"error": "unauthorized"})
			return
		}
		c.Next()
	}
}

func UpdateUser(db *gorm.DB) gin.HandlerFunc {
	return func(c *gin.Context) {
		var input User
		c.BindJSON(&input)

		db.Model(&User{}).Where("id = " + c.Param("id")).Updates(input)

		go func() {
			sendAudit(c.Request.Context(), c.ClientIP(), input)
		}()

		c.JSON(200, input)
	}
}

type User struct {
	ID       uint
	Email    string
	Password string
	IsAdmin  bool
	Active   bool
}
```

Пользователи жалуются, что не могут отключить аккаунт (`"active": false`). Найдите причину и остальные проблемы.
MD,
    'hints' => ['Останавливает ли `return` цепочку middleware?', 'Что `Updates` делает с нулевыми значениями структуры?', 'Что станет с контекстом запроса, когда ответ отправлен?'],
    'rubric' => [
        ['critical', 'После `401` обработчик всё равно выполнится: нужен `AbortWithStatusJSON`'],
        ['critical', 'SQL-инъекция в `Where`'],
        ['critical', '`Updates` со структурой пропускает `false`: нужны указатели, map или `Select`'],
        ['critical', 'Привязка к `User`: клиент может прислать `isAdmin` и `password`'],
        ['middle', 'Не проверены ошибки `BindJSON` и запроса, `RowsAffected`'],
        ['middle', 'В горутине отменённый контекст запроса и сам `c`: `c.Copy()`, отдельный контекст'],
        ['plus', 'Ответ отдаёт пароль; сравнение токена за постоянное время; пустой `TOKEN` пропустит всех'],
    ],
    'a' => <<<'MD'
```go
type updateUser struct {
	Email  *string `json:"email" binding:"omitempty,email"`
	Active *bool   `json:"active"`
}

var input updateUser
if err := c.ShouldBindJSON(&input); err != nil {
	c.JSON(http.StatusUnprocessableEntity, gin.H{"error": "неверные данные"})
	return
}

result := db.WithContext(c.Request.Context()).Model(&User{}).Where("id = ?", c.Param("id")).Updates(input)
```

Указатель отличает «поле не прислали» (`nil`) от «прислали `false`». GORM пропустит только `nil`.

Контекст запроса отменяется, как только обработчик вернулся, поэтому аудит в горутине, скорее всего, не отправится. Нужен `context.WithoutCancel` с таймаутом, а надёжнее — очередь: горутина пропадёт при перезапуске сервиса.
MD,
];
