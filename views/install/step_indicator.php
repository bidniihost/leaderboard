<?php
/**
 * Step indicator partial for install wizard
 * Variables expected: $currentStep (1-5), $currentLang
 * 
 * Author: untake
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */
$stepUrls = [
    1 => '/' . e($currentLang) . '/install',
    2 => '/' . e($currentLang) . '/install/step2',
    3 => '/' . e($currentLang) . '/install/step3',
    4 => '/' . e($currentLang) . '/install/step4',
    5 => '/' . e($currentLang) . '/install/step5',
];
?>
<div class="install-logo">
    <img src="/images/awesome/awesome_logo.png" alt="Logo">
</div>
<div class="step-indicator">
    <?php for ($i = 1; $i <= 5; $i++): ?>
        <?php
        $class = 'step-dot';
        if ($i < $currentStep) $class .= ' completed';
        elseif ($i === $currentStep) $class .= ' active';
        ?>
        <?php if ($i < $currentStep): ?>
            <a href="<?= $stepUrls[$i] ?>" class="step-link" aria-label="Step <?= $i ?> completed"><div class="<?= $class ?>"><i class="fas fa-check" aria-hidden="true"></i></div></a>
        <?php elseif ($i === $currentStep): ?>
            <div class="<?= $class ?>" aria-current="step"><?= $i ?></div>
        <?php else: ?>
            <div class="<?= $class ?>"><?= $i ?></div>
        <?php endif; ?>
    <?php endfor; ?>
</div>

