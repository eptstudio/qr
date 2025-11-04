
import React from 'react';
import { motion } from 'framer-motion';
import { Sparkles, Star } from 'lucide-react';

const specials = [
  { id: 1, name: 'Günün Menüsü', price: '250₺', rating: '4.9', image: 'A beautiful plate of the daily special menu' },
  { id: 2, name: 'Şefin Spesiyali', price: '320₺', rating: '5.0', image: 'A gourmet dish created by the chef' },
  { id: 3, name: 'Haftanın Yıldızı', price: '280₺', rating: '4.8', image: 'The most popular dish of the week' },
  { id: 4, name: 'Yeni Lezzet', price: '190₺', rating: 'Yeni!', image: 'A newly introduced delicious meal' },
];

const SpecialsSection = () => {
  return (
    <div className="py-8">
      <motion.div
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        className="px-5 mb-4 flex justify-between items-center"
      >
        <h2 className="text-xl font-semibold text-white">Özel Seçimler</h2>
        <a href="#" className="text-sm text-amber-400 font-medium">Tümü</a>
      </motion.div>

      <div className="pl-5">
        <div className="flex space-x-4 overflow-x-auto pb-4 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          {specials.map((special, index) => (
            <motion.div
              key={special.id}
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 0.1 + index * 0.1 }}
              className="flex-shrink-0 w-64 rounded-xl shadow-lg overflow-hidden group"
            >
              <div className="relative">
                <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent z-10"/>
                <img
                  class="w-full h-40 object-cover group-hover:scale-105 transition-transform duration-300"
                  alt={special.name}
                 src="https://images.unsplash.com/photo-1595872018818-97555653a011" />
                <div className="absolute top-2 right-2 z-20 bg-black/50 text-white text-xs px-2 py-1 rounded-full flex items-center gap-1">
                  <Star className="w-3 h-3 text-amber-400" fill="currentColor" />
                  <span>{special.rating}</span>
                </div>
                <div className="absolute bottom-0 left-0 p-3 z-20">
                  <h3 className="font-bold text-white text-lg">{special.name}</h3>
                  <p className="text-amber-400 font-semibold">{special.price}</p>
                </div>
              </div>
            </motion.div>
          ))}
        </div>
      </div>
    </div>
  );
};

export default SpecialsSection;
