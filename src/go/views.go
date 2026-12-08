package skeleton

import (
	laravel "go.laravel.com"

	views "github.com/vendor-name/skeleton/resources/views/go"
)

func registerViews(app *laravel.Registrar) {
	app.Views("skeleton", views.Files)
}
