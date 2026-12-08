package migrations

import "go.laravel.com/db"

var All = []db.Migration{
	{Name: "2026_01_01_000000_create_skeleton_placeholder_table", Run: createSkeletonPlaceholderTable},
}
