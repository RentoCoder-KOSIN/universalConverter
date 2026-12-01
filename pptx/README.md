# Universal Converter 作品紹介スライド

プロジェクトの `PROJECT.md`、`README.md`、変換設定をもとにした発表用スライドです。背景色はサイトの `public/css/site.css` と同じ `#F3F6FD` を維持し、同じ CSS にある青・橙の淡い背景アクセントを反映しています。文字、色付きラベル、カードなどの装飾を加えています。

## PowerPoint の生成

プロジェクト直下で実行します。

```bash
python -m pip install -r pptx/requirements.txt
python pptx/generate_presentation.py
```

出力先: `pptx/Universal_Converter_作品紹介.pptx`

## 内容

1. 表紙
2. プロジェクトのねらい
3. システム構成
4. 作品の主な機能
5. 利用者の操作フロー
6. 安全に扱うための工夫
7. 開発状況と今後

ブラウザーでの実操作、Docker ビルド、Render デプロイは未確認として記載しています。
