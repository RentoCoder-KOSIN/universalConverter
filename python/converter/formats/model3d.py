from pathlib import Path


def model3d_convert(input_path, output_path):
    import trimesh

    source = Path(input_path)
    target = Path(output_path)
    try:
        model = trimesh.load(source, force="scene")
        if isinstance(model, trimesh.Scene) and not model.geometry:
            raise ValueError("3D モデルに形状がありません")
        if target.suffix.lower() == ".obj":
            exported = model.export(file_type="obj")
            target.write_text(exported, encoding="utf-8")
        else:
            model.export(target)
    except (ValueError, KeyError, TypeError) as error:
        raise ValueError("3D モデルを読み込めませんでした") from error
