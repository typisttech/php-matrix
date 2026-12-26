package internal

import (
	"errors"
	"os"
	"path/filepath"
)

type txtarWriter interface {
	Name() string
	Write(f *os.File) error
}

func Generate[T txtarWriter](name string, cases ...T) error {
	os.Stdout.WriteString("\n==> Generating " + name + " scripts\n\n")

	dir, err := filepath.Abs("testdata")
	if err != nil {
		return err
	}
	os.Stdout.WriteString(dir + "\n")

	if err := ensureDirEmpty(dir); err != nil {
		return err
	}

	r, err := os.OpenRoot(dir)
	if err != nil {
		return err
	}
	defer r.Close()

	for _, w := range cases {
		n := sanitizeFilename(w.Name()) + ".txtar"
		os.Stdout.WriteString("  - " + n + "\n")

		f, err := r.Create(n)
		if err != nil {
			return err
		}
		writeErr := w.Write(f)
		if err := errors.Join(writeErr, f.Close()); err != nil {
			return err
		}
	}

	return nil
}
