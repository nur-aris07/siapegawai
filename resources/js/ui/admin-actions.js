export function adminButton(node, variant = 'secondary', compact = true) {
    const role = ['primary','secondary','destructive'].includes(variant) ? variant : 'secondary';
    node.classList.add('button', role === 'primary' ? 'button-primary' : 'button-outline', 'sg-button', `sg-button--${role}`);
    if (compact) node.classList.add('button-compact');
    node.dataset.sgVariant = role;
    if (role === 'destructive') node.setAttribute('data-sg-confirm-action','');
    return node;
}
export function adminActionLink(node, danger = false) {
    node.classList.add('sg-action-link');
    if (danger) node.classList.add('sg-action-link--danger');
    return node;
}
