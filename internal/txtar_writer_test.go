package internal_test

import (
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"testing"

	"github.com/typisttech/php-matrix/internal"
)

type fixture string

func (f fixture) Name() string {
	return string(f)
}

func (f fixture) Write(file *os.File) error {
	_, err := file.WriteString(string(f))
	return err
}

func TestGenerateWithLowFileDescriptorLimit(t *testing.T) {
	t.Parallel()

	const childEnv = "PHP_MATRIX_TEST_LOW_NOFILE"
	const count = 64

	if os.Getenv(childEnv) == "1" {
		cases := make([]fixture, count)
		for i := range cases {
			cases[i] = fixture(fmt.Sprintf("case-%d", i))
		}
		if err := internal.Generate("descriptor limit", cases...); err != nil {
			t.Fatal(err)
		}
		return
	}

	shell, err := exec.LookPath("sh")
	if err != nil {
		t.Skip("sh is required to set the child process descriptor limit")
	}
	testBinary, err := os.Executable()
	if err != nil {
		t.Fatal(err)
	}

	dir := t.TempDir()
	//nolint:gosec // The fixed shell command runs this test binary with a lower descriptor limit.
	cmd := exec.CommandContext(
		t.Context(),
		shell,
		"-c",
		`ulimit -n 64 && exec "$@"`,
		"sh",
		testBinary,
		"-test.run=^TestGenerateWithLowFileDescriptorLimit$",
	)
	cmd.Dir = dir
	cmd.Env = append(cmd.Environ(), childEnv+"=1")
	output, err := cmd.CombinedOutput()
	if err != nil {
		t.Fatalf("generate fixtures: %v\n%s", err, output)
	}

	files, err := os.ReadDir(filepath.Join(dir, "testdata"))
	if err != nil {
		t.Fatal(err)
	}
	if len(files) != count {
		t.Errorf("generated %d fixtures, want %d", len(files), count)
	}
}
