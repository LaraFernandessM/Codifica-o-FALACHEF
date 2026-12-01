<?php
require_once 'includes/auth.php';
exigirLogin();
require_once 'includes/funcoes.php';

$erro = '';
$valores = ['nome' => '', 'genero' => '', 'pais' => '', 'descricao' => ''];
$generosPermitidos = ['Masculino', 'Feminino', 'Outro'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valores as $campo => $_v) {
        $valores[$campo] = trim($_POST[$campo] ?? '');
    }

    if (in_array('', $valores, true)) {
        $erro = 'Preencha todos os campos obrigatórios.';
    } elseif (!in_array($valores['genero'], $generosPermitidos, true)) {
        $erro = 'Selecione um gênero válido.';
    } elseif (mb_strlen($valores['nome']) > 80 || mb_strlen($valores['pais']) > 60 || mb_strlen($valores['descricao']) > 400) {
        $erro = 'Algum campo ultrapassou o tamanho máximo permitido.';
    } elseif (chefPorNome($valores['nome']) !== null) {
        $erro = 'Já existe um chef cadastrado com esse nome.';
    } else {
        $caminhoImagem = uploadImagem('imagem_chef', $valores['nome']);

        if ($caminhoImagem === '') {
            $erro = 'Envie uma imagem JPG, PNG ou WEBP de até 2 MB.';
        } else {
            try {
                criarChef($valores['nome'], $valores['genero'], $valores['pais'], $valores['descricao'], $caminhoImagem);
                $_SESSION['flash'] = 'Chef "' . $valores['nome'] . '" cadastrado com sucesso!';
                header('Location: gerenciar-chef.php');
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $erro = 'Já existe um chef cadastrado com esse nome.';
                } else {
                    error_log('Fala Chef - erro ao cadastrar chef: ' . $e->getMessage());
                    $erro = 'Não foi possível salvar o chef. Tente novamente.';
                }
                // remove a imagem enviada, já que o chef não foi gravado
                @unlink(__DIR__ . '/' . $caminhoImagem);
            }
        }
    }
}

$sucesso = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fala Chef - Gerencie seu Chef</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include 'includes/header.php'; ?>
  <div class="checker-top"></div>

  <main class="container">
    <h1 class="page-title">
      <span class="line1" style="font-size: 1.45rem; letter-spacing: 2px;">GERENCIE <span class="small-sub">seu</span></span>
      <span class="line2">Chef!</span>
    </h1>

    <?php if ($sucesso): ?>
      <div class="alert-success"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="alert-msg"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="gerenciar-chef.php" enctype="multipart/form-data" class="form-split">
      <div>
        <div class="form-group">
          <label for="nome">Nome do chef*</label>
          <input type="text" id="nome" name="nome" class="form-control" value="<?= htmlspecialchars($valores['nome']) ?>" maxlength="80" required>
        </div>

        <div class="form-group">
          <label for="genero">Gênero*</label>
          <select id="genero" name="genero" class="form-control" required>
            <option value="">Selecione</option>
            <?php foreach ($generosPermitidos as $g): ?>
              <option value="<?= $g ?>" <?= $valores['genero'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="pais">País do chef*</label>
          <input type="text" id="pais" name="pais" class="form-control" value="<?= htmlspecialchars($valores['pais']) ?>" maxlength="60" required>
        </div>

        <div class="form-group">
          <label for="descricao">Descrição do chef*</label>
          <textarea id="descricao" name="descricao" class="form-control" rows="4" maxlength="400" required><?= htmlspecialchars($valores['descricao']) ?></textarea>
        </div>
      </div>

      <div class="upload-area-wrapper">
        <div style="width: 100%;">
          <label style="display:block; font-size:0.78rem; color:var(--text-muted); margin-bottom:5px;">Imagem do chef*</label>
          <div class="upload-top-row">
            <div class="image-preview-box" onclick="document.getElementById('inputImagemChef').click()">
              <img id="previewChef" alt="Prévia" style="display:none;">
              <div id="placeholderChef">JPG / PNG / WEBP<br><br>até 2 MB</div>
            </div>

            <div class="image-actions">
              <input type="file" id="inputImagemChef" name="imagem_chef" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="mostrarPreview(this, 'previewChef', 'placeholderChef')">
              <button type="button" class="btn-outline" onclick="document.getElementById('inputImagemChef').click()">EDITAR</button>
              <button type="button" class="btn-outline" onclick="limparPreview('inputImagemChef', 'previewChef', 'placeholderChef')">EXCLUIR</button>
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
