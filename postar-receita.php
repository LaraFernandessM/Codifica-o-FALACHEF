<?php
require_once 'includes/auth.php';
exigirLogin();
require_once 'includes/funcoes.php';

$erro = '';
$valores = ['titulo' => '', 'chef' => '', 'descricao' => '', 'ingredientes' => '', 'modo_preparo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valores as $campo => $_v) {
        $valores[$campo] = trim($_POST[$campo] ?? '');
    }

    $chefSelecionado = chefPorNome($valores['chef']);
    $categoriaId = categoriaIdPorNome('Postados recentemente');

    if (in_array('', $valores, true)) {
        $erro = 'Preencha todos os campos obrigatórios.';
    } elseif ($chefSelecionado === null) {
        $erro = 'Escolha um chef da lista de chefs cadastrados.';
    } elseif ($categoriaId === null) {
        $erro = 'Categoria padrão não encontrada. Importe novamente o bd.sql.';
    } elseif (mb_strlen($valores['titulo']) > 120 || mb_strlen($valores['descricao']) > 250) {
        $erro = 'Título (máx. 120) ou descrição (máx. 250) muito longos.';
    } else {
        $caminhoImagem = uploadImagem('imagem_receita', $valores['titulo']);

        if ($caminhoImagem === '') {
            $erro = 'Envie uma imagem JPG, PNG ou WEBP de até 2 MB.';
        } else {
            try {
                criarReceita(
                    $valores['titulo'],
                    (int)$chefSelecionado['id'],
                    $categoriaId,
                    isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null,
                    $valores['descricao'],
                    $valores['ingredientes'],
                    $valores['modo_preparo'],
                    $caminhoImagem
                );

                // PRG: evita reenvio do formulário ao atualizar a página
                $_SESSION['flash'] = 'Receita "' . $valores['titulo'] . '" postada com sucesso!';
                header('Location: postar-receita.php');
                exit;
            } catch (PDOException $e) {
                error_log('Fala Chef - erro ao postar receita: ' . $e->getMessage());
                $erro = 'Não foi possível salvar a receita. Tente novamente.';
                @unlink(__DIR__ . '/' . $caminhoImagem);
            }
        }
    }
}

$sucesso = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$chefsCadastrados = listarChefs();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fala Chef - Poste sua Receita</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include 'includes/header.php'; ?>
  <div class="checker-top"></div>

  <main class="container">
    <h1 class="page-title">
      <span class="line1" style="font-size: 1.45rem; letter-spacing: 2px;">POSTE <span class="small-sub">sua</span></span>
      <span class="line2">Receita!</span>
    </h1>

    <?php if ($sucesso): ?>
      <div class="alert-success"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="alert-msg"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="postar-receita.php" enctype="multipart/form-data" class="form-split">
      <div>
        <div class="form-group">
          <label for="titulo">Nome da receita*</label>
          <input type="text" id="titulo" name="titulo" class="form-control" value="<?= htmlspecialchars($valores['titulo']) ?>" maxlength="120" required>
        </div>

        <div class="form-group">
          <label for="chef">Chef*</label>
          <input type="text" id="chef" name="chef" class="form-control" list="listaChefs" value="<?= htmlspecialchars($valores['chef']) ?>" required>
          <datalist id="listaChefs">
            <?php foreach ($chefsCadastrados as $c): ?>
              <option value="<?= htmlspecialchars($c['nome']) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="form-group">
          <label for="descricao">Descrição da receita*</label>
          <input type="text" id="descricao" name="descricao" class="form-control" value="<?= htmlspecialchars($valores['descricao']) ?>" maxlength="250" required>
        </div>

        <div class="form-group">
          <label for="ingredientes">Ingredientes* (um por linha)</label>
          <textarea id="ingredientes" name="ingredientes" class="form-control" rows="5" required><?= htmlspecialchars($valores['ingredientes']) ?></textarea>
        </div>

        <div class="form-group">
          <label for="modo_preparo">Modo de preparo*</label>
          <textarea id="modo_preparo" name="modo_preparo" class="form-control" rows="6" required><?= htmlspecialchars($valores['modo_preparo']) ?></textarea>
        </div>
      </div>

      <div class="upload-area-wrapper">
        <div style="width: 100%;">
          <label style="display:block; font-size:0.78rem; color:var(--text-muted); margin-bottom:5px;">Imagem da receita*</label>
          <div class="upload-top-row">
            <div class="image-preview-box" onclick="document.getElementById('inputImagemReceita').click()">
              <img id="previewReceita" alt="Prévia" style="display:none;">
              <div id="placeholderReceita">JPG / PNG / WEBP<br><br>até 2 MB</div>
            </div>

            <div class="image-actions">
              <input type="file" id="inputImagemReceita" name="imagem_receita" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="mostrarPreview(this, 'previewReceita', 'placeholderReceita')">
              <button type="button" class="btn-outline" onclick="document.getElementById('inputImagemReceita').click()">EDITAR</button>
              <button type="button" class="btn-outline" onclick="limparPreview('inputImagemReceita', 'previewReceita', 'placeholderReceita')">EXCLUIR</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-postar">POSTAR</button>
      </div>
    </form>
  </main>

  <div class="checker-bottom"></div>

  <script>
    function mostrarPreview(input, imgId, placeholderId) {
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
          const img = document.getElementById(imgId);
          img.src = e.target.result;
          img.style.display = 'block';
          document.getElementById(placeholderId).style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
      }
    }
    function limparPreview(inputId, imgId, placeholderId) {
      document.getElementById(inputId).value = '';
      const img = document.getElementById(imgId);
      img.src = '';
      img.style.display = 'none';
      document.getElementById(placeholderId).style.display = 'block';
    }
  </script>
</body>
</html>
