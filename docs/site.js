const groups = [
  {'homepage-ocean':'Ocean theme','homepage-berry':'Berry theme','homepage-pine':'Pine theme',dark:'Dark theme', mobile:'Mobile view','navigation-dropdown':'Forum navigation','user-topic-message-technical-details':'Technical details','user-topic-message':'Topic and replies','user-login':'Signed-in view'},
  {'user-member-center':'Member center','user-notifications':'Notifications','user-profile-menu':'Profile menu','edit-profile':'Edit profile','my-topic':'Member activity'},
  {dashboard:'Dashboard',topics:'Topics',categories:'Categories',replies:'Replies',moderation:'Moderation',reports:'Reports',options:'Forum options'}
];
const all = Object.entries(Object.assign({}, ...groups));
const url = key => 'assets/jtforum-' + key + '.jpg';
const find = selector => document.querySelector(selector);
const dialog = find('dialog');
let current = 0, theme = 0;
function enlarge(index) {
  current = (index + all.length) % all.length;
  const [key,title] = all[current];
  find('#caption').textContent = title;
  find('dialog img').src = url(key);
  find('dialog img').alt = title;
  if (!dialog.open) dialog.showModal();
  find('.scroll').scrollTop = 0;
}
const [prev,next,closeButton] = dialog.querySelectorAll('button');
prev.onclick = () => enlarge(current-1);
next.onclick = () => enlarge(current+1);
closeButton.onclick = () => dialog.close();
dialog.onkeydown = e => {
  if(e.key === 'ArrowRight') next.click();
  if(e.key === 'ArrowLeft') prev.click();
};
dialog.onclick = e => {if(e.target === dialog) dialog.close()};
find('.desktop').onclick = () => enlarge(theme);
find('.phone').onclick = () => enlarge(4);
function choices(selector, action){
  const buttons = document.querySelectorAll(selector+' button');
  buttons.forEach((button,i) => button.onclick = () => {
    buttons.forEach(b => b.setAttribute('aria-pressed', b === button));
    action(i);
  });
  buttons[0].click();
}
choices('.themes', i => {
  theme = i;
  find('.desktop img').src = url(all[i][0]);
  find('.desktop img').alt = all[i][1];
});
choices('.filters', i => {
  const gallery = find('.gallery');
  gallery.replaceChildren();
  for(const [key,title] of Object.entries(groups[i])){
    const button = document.createElement('button');
    const img = new Image();
    img.loading = 'lazy';
    img.src = url(key);
    img.alt = '';
    const label = document.createElement('span');
    label.textContent = title;
    button.append(img,label);
    button.onclick = () => enlarge(all.findIndex(pair => pair[0] === key));
    gallery.append(button);
  }
});
const menu = find('#toggle');
function toggle(open){
  menu.setAttribute('aria-expanded',open);
  find('nav').classList.toggle('open',open);
}
menu.onclick = () => toggle(menu.getAttribute('aria-expanded') === 'false');
find('nav').onclick = () => toggle(false);
document.addEventListener('keydown', e => {if(e.key === 'Escape') toggle(false)});
