package skeleton

import (
	laravel "go.laravel.com"
	"go.laravel.com/config"
	"go.laravel.com/routing"
)

func registerRoutes(app *laravel.Registrar) {
	app.Web(func(route *routing.Router, _ *config.Config) {
		// route.Get("/skeleton", func(r *web.Request) *web.Response {
		// 	return web.Text("Skeleton placeholder route.")
		// }).Name("skeleton.placeholder")
	})
}
