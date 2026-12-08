package skeleton_test

import (
	"testing"

	laravel "go.laravel.com"
	"go.laravel.com/laraveltest"

	/* @chisel-migrations */
	"go.laravel.com/db"
	"go.laravel.com/db/sqlite"
	/* @end-chisel-migrations */

	skeleton "github.com/vendor-name/skeleton/src/go"
)

func newApp(t testing.TB, with ...laraveltest.Option) *laraveltest.Client {
	t.Helper()
	/* @chisel-migrations */

	with = append([]laraveltest.Option{
		laraveltest.Env(map[string]string{"DATABASE_URL": "sqlite::memory:"}),
		laraveltest.RefreshDatabase,
	}, with...)
	/* @end-chisel-migrations */

	return laraveltest.New(t, laravel.Options{
		/* @chisel-migrations */
		Drivers: []db.Driver{sqlite.Driver},

		/* @end-chisel-migrations */
		Packages: []laravel.Package{skeleton.New()},
	}, with...)
}
