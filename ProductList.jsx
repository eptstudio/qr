
import React from 'react';
import { motion } from 'framer-motion';
import { Star, PlusCircle } from 'lucide-react';
import { useToast } from "@/components/ui/use-toast";

const mockProducts = [
  { id: 1, name: 'Adana Kebap', price: '180', rating: 4.8, description: 'Acılı, özel baharatlı zırh kıyması.', image: 'A delicious Adana kebab served with bulgur and salad' },
  { id: 2, name: 'Kuzu Şiş', price: '220', rating: 4.9, description: 'Lokum gibi, marine edilmiş kuzu eti.', image: 'Juicy lamb shish kebab skewers' },
  { id: 3, name: 'Tavuk Şiş', price: '150', rating: 4.7, description: 'Özel sosla marine edilmiş tavuk parçaları.', image: 'Grilled chicken shish kebab on a plate' },
  { id: 4, name: 'Karışık Izgara', price: '280', rating: 5.0, description: 'Adana, kuzu şiş, tavuk ve pirzola.', image: 'A large mixed grill platter with various meats' },
  { id: 5, name: 'Ali Nazik', price: '190', rating: 4.8, description: 'Patlıcanlı yoğurt yatağında kuşbaşı et.', image: 'Ali Nazik kebab in a traditional bowl' },
  { id: 6, name: 'Beyti Sarma', price: '210', rating: 4.9, description: 'Lavaşa sarılı, yoğurt ve soslu beyti.', image: 'Beyti Sarma kebab with yogurt and tomato sauce' },
];

const ProductList = ({ category }) => {
  const { toast } = useToast();

  const handleAddToCart = () => {
    toast({
      title: "🚧 Özellik yolda!",
      description: "Bu özellik henüz eklenmedi. Bir sonraki isteğinizde talep edebilirsiniz! 🚀",
      variant: "destructive",
    });
  };

  return (
    <div className="p-5 pb-20">
      <div className="space-y-4">
        {mockProducts.map((product, index) => (
          <motion.div
            key={product.id}
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: index * 0.1 }}
            className="bg-neutral-700/50 rounded-xl shadow-lg overflow-hidden border border-neutral-700 hover:border-amber-400/50 transition-colors group"
          >
            <div className="flex">
              <div className="w-28 h-auto flex-shrink-0">
                 <img 
                  className="w-full h-full object-cover"
                  alt={product.name}
                  src="https://images.unsplash.com/photo-1635865165118-917ed9e20936" />
              </div>

              <div className="p-4 flex flex-col flex-1">
                <h3 className="font-bold text-white text-lg">{product.name}</h3>
                <p className="text-neutral-400 text-sm mt-1 flex-grow">{product.description}</p>
                
                <div className="flex items-center justify-between mt-3">
                  <p className="text-amber-400 font-bold text-xl">{product.price}<span className="text-base">₺</span></p>
                  <motion.button 
                    whileTap={{ scale: 0.9 }}
                    onClick={handleAddToCart}
                    className="bg-amber-400/20 text-amber-300 rounded-full p-2 group-hover:bg-amber-400 group-hover:text-neutral-900 transition-all"
                  >
                    <PlusCircle className="w-6 h-6" />
                  </motion.button>
                </div>
              </div>
            </div>
          </motion.div>
        ))}
      </div>
    </div>
  );
};

export default ProductList;
