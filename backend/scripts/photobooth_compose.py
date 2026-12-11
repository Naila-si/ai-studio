import sys
from PIL import Image
from rembg import remove, new_session


def main():
    if len(sys.argv) != 4:
        print("Usage: python photobooth_compose.py input background output")
        sys.exit(1)

    input_path = sys.argv[1]
    background_path = sys.argv[2]
    output_path = sys.argv[3]

    # Gunakan model ringan untuk memisahkan subjek.
    session = new_session("u2netp")

    # Buka foto asli.
    with Image.open(input_path) as image:
        original = image.convert("RGB")

    # Hapus background asli dan pertahankan transparansi.
    subject = remove(original, session=session).convert("RGBA")

    # Buka background hasil Stable Diffusion.
    with Image.open(background_path) as image:
        background = image.convert("RGB")

    width, height = background.size

    # Sesuaikan ukuran subjek tanpa mengubah proporsi.
    subject.thumbnail((int(width * 0.90), int(height * 0.94)))

    # Letakkan subjek di tengah bagian bawah.
    x = (width - subject.width) // 2
    y = height - subject.height

    # Gabungkan subjek dengan background baru.
    canvas = background.convert("RGBA")
    canvas.alpha_composite(subject, (x, y))

    # Simpan hasil akhir.
    canvas.convert("RGB").save(
        output_path,
        format="PNG",
        optimize=True
    )

    print("SUCCESS")


if __name__ == "__main__":
    main()
