package internal_test

import (
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"testing"

	"github.com/typisttech/php-matrix/internal"
)

const (
	lowFileDescriptorDirEnv = "PHP_MATRIX_TEST_LOW_NOFILE_DIR"
	fixtureCount            = 64
)

type fixture string

func (f fixture) Name() string {
	return string(f)
}

func (f fixture) Write(file *os.File) error {
	_, err := file.WriteString(string(f))
	return err
}

// Run fixture generation in a subprocess so the descriptor limit
// does not affect other tests running in parallel.
func TestMain(m *testing.M) {
	if dir := os.Getenv(lowFileDescriptorDirEnv); dir != "" {
		if err := os.Chdir(dir); err != nil {
			fmt.Fprintln(os.Stderr, err)
			os.Exit(1)
		}
		// Generate clears testdata, so refuse to use an existing directory.
		if err := os.Mkdir("testdata", 0o750); err != nil {
			fmt.Fprintln(os.Stderr, err)
			os.Exit(1)
		}

		cases := make([]fixture, fixtureCount)
		for i := range cases {
			cases[i] = fixture(fmt.Sprintf("case-%d", i))
		}
		if err := internal.Generate("descriptor limit", cases...); err != nil {
			fmt.Fprintln(os.Stderr, err)
			os.Exit(1)
		}
		return
	}

	os.Exit(m.Run())
}

func TestGenerate_LowFileDescriptorLimit(t *testing.T) {
	t.Parallel()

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
	)
	cmd.Env = append(cmd.Environ(), lowFileDescriptorDirEnv+"="+dir)
	output, err := cmd.CombinedOutput()
	if err != nil {
		t.Fatalf("generate fixtures: %v\n%s", err, output)
	}

	files, err := os.ReadDir(filepath.Join(dir, "testdata"))
	if err != nil {
		t.Fatal(err)
	}
	if len(files) != fixtureCount {
		t.Errorf("generated %d fixtures, want %d", len(files), fixtureCount)
	}
}
