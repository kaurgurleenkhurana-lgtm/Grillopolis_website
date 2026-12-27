let currentSlide = 0;
const slider = document.getElementById("sliderContainer");
const visibleCards = 5;

function moveSlide(direction) {
  const totalItems = slider.children.length;
  const maxSlide = Math.ceil(totalItems / visibleCards) - 1;

  currentSlide += direction;
  if (currentSlide < 0) currentSlide = 0;
  if (currentSlide > maxSlide) currentSlide = maxSlide;

  const productWidth = slider.children[0].offsetWidth + 20; // gap included
  const distance = currentSlide * productWidth * visibleCards;
  slider.style.transform = `translateX(-${distance}px)`;
}
