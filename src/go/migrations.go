package skeleton

import (
	laravel "go.laravel.com"

	migrations "github.com/vendor-name/skeleton/database/migrations/go"
)

func registerMigrations(app *laravel.Registrar) {
	app.Migrations(migrations.All...)
}
