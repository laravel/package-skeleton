package migrations

import (
	"context"

	"go.laravel.com/schema"
)

func createSkeletonPlaceholderTable(ctx context.Context) error {
	return schema.Create(ctx, "skeleton_placeholder", func(table *schema.Blueprint) {
		table.ID()
		table.Timestamps()
	})
}
