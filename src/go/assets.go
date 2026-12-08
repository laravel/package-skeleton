package skeleton

import (
	"io/fs"

	laravel "go.laravel.com"

	public "github.com/vendor-name/skeleton"
)

func registerAssets(app *laravel.Registrar) error {
	files, err := fs.Sub(public.Files, "public")
	if err != nil {
		return err
	}
	app.Assets("skeleton", files)

	return nil
}
