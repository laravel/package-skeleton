package skeleton

import (
	"context"

	laravel "go.laravel.com"
)

/* @chisel-config */
type Config struct {
	Placeholder string
}

/* @end-chisel-config */
type Skeleton struct {
	/* @chisel-config */
	configure []func(cfg *Config)
	config    Config
	/* @end-chisel-config */
}

func New() *Skeleton {
	return &Skeleton{}
}

func From(ctx context.Context) *Skeleton {
	return laravel.ServicesOf[*Skeleton](ctx)
}

/* @chisel-config */
func (s *Skeleton) Configure(change func(cfg *Config)) *Skeleton {
	s.configure = append(s.configure, change)

	return s
}

func (s *Skeleton) Config() Config {
	return s.config
}

/* @end-chisel-config */
// Register any application services.
func (s *Skeleton) Register(app *laravel.Registrar) error {
	/* @chisel-config */
	cfg := Config{
		Placeholder: app.Env().String("SKELETON_PLACEHOLDER", "default"),
	}
	for _, change := range s.configure {
		change(&cfg)
	}
	s.config = cfg

	/* @end-chisel-config */
	app.Services(s)
	/* @chisel-routes */

	registerRoutes(app)
	/* @end-chisel-routes */
	/* @chisel-views */

	registerViews(app)
	/* @end-chisel-views */
	/* @chisel-assets */

	if err := registerAssets(app); err != nil {
		return err
	}
	/* @end-chisel-assets */
	/* @chisel-migrations */

	registerMigrations(app)
	/* @end-chisel-migrations */
	/* @chisel-commands */

	app.Commands(SkeletonCommand{})
	/* @end-chisel-commands */

	return nil
}
