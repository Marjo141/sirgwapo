<?php
$requestStages = ['Pending', 'Processing', 'Ready for Release', 'Released'];
$activeRequestStage = array_search($requestStatus ?? '', $requestStages, true);
$activeRequestStage = $activeRequestStage === false ? -1 : $activeRequestStage;
$requestProgressFill = $activeRequestStage < 0
    ? 0
    : (int)round(($activeRequestStage / (count($requestStages) - 1)) * 75);
?>
<ol class="progress-stepper request-progress-stepper"
    style="--progress-fill: <?= $requestProgressFill ?>%"
    aria-label="Request progress for <?= htmlspecialchars((string)($requestNumber ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($requestStages as $stageIndex => $stageName): ?>
        <?php
        $stageClass = $activeRequestStage >= 0 && $stageIndex < $activeRequestStage
            ? 'is-complete'
            : ($stageIndex === $activeRequestStage ? 'is-current' : 'is-upcoming');
        ?>
        <li class="progress-step <?= $stageClass ?>" <?= $stageIndex === $activeRequestStage ? 'aria-current="step"' : '' ?>>
            <span class="progress-marker" aria-hidden="true"><?= $stageIndex < $activeRequestStage ? '&#10003;' : $stageIndex + 1 ?></span>
            <span class="progress-step-label"><?= htmlspecialchars($stageName, ENT_QUOTES, 'UTF-8') ?></span>
        </li>
    <?php endforeach; ?>
</ol>
