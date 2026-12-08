package skeleton_test

import (
	"testing"

	/* @chisel-config */
	"go.laravel.com/laraveltest"
	/* @end-chisel-config */
	/* @chisel-views */
	"go.laravel.com/view"
	/* @end-chisel-views */

	skeleton "github.com/vendor-name/skeleton/src/go"
)

func TestItResolvesTheSingleton(t *testing.T) {
	if skeleton.From(newApp(t).Context()) == nil {
		t.Fatal("the application should resolve the package")
	}
}

/* @chisel-config */
func TestItMergesThePackageConfig(t *testing.T) {
	if got := skeleton.From(newApp(t).Context()).Config().Placeholder; got != "default" {
		t.Fatalf("got %q", got)
	}
}

func TestItReadsThePackageConfigFromTheEnvironment(t *testing.T) {
	client := newApp(t, laraveltest.Env(map[string]string{"SKELETON_PLACEHOLDER": "custom"}))

	if got := skeleton.From(client.Context()).Config().Placeholder; got != "custom" {
		t.Fatalf("got %q", got)
	}
}

/* @end-chisel-config */
/* @chisel-views */
func TestItLoadsThePackageViews(t *testing.T) {
	if !view.Exists(newApp(t).Context(), "skeleton::placeholder") {
		t.Fatal("the package view should exist")
	}
}

/* @end-chisel-views */
/* @chisel-commands */
func TestItRegistersTheCommand(t *testing.T) {
	newApp(t).Command("skeleton:placeholder").AssertSuccessful().AssertOutputContains("Skeleton placeholder command executed.")
}

/* @end-chisel-commands */
/* @chisel-assets */
func TestItServesThePackageAssets(t *testing.T) {
	newApp(t).Get("/vendor/skeleton/app.css").AssertOK()
}

/* @end-chisel-assets */
/* @chisel-migrations */
func TestItRunsThePackageMigrations(t *testing.T) {
	newApp(t).AssertDatabaseEmpty("skeleton_placeholder")
}

/* @end-chisel-migrations */
