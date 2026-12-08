package skeleton

import (
	"context"

	"go.laravel.com/console"
)

type SkeletonCommand struct{}

// The command signature.
func (SkeletonCommand) Name() string { return "skeleton:placeholder" }

// The command description.
func (SkeletonCommand) Description() string {
	return "Placeholder command shipped by the package skeleton."
}

// Execute the console command.
func (SkeletonCommand) Run(_ context.Context, c *console.Console) error {
	c.Line("Skeleton placeholder command executed.")

	return nil
}
