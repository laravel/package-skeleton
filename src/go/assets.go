package skeleton

import (
	"io/fs"

	laravel "go.laravel.com"

	"github.com/vendor-name/skeleton/resources"
)

func registerAssets(app *laravel.Registrar) error {
	files, err := fs.Sub(resources.Dist, "dist")
	if err != nil {
		return err
	}
	app.Assets("skeleton", files)

	return nil
}
