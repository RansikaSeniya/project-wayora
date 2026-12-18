"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { motion } from "framer-motion";
import { useBowl } from "@/components/BowlContext";
import { useAuth } from "@/components/AuthContext";
import { apiRequest } from "@/lib/api";
import { Button } from "@/components/ui/button";
import {
  AlertCircle,
  ArrowRight,
  CheckCircle2,
  CreditCard,
  Loader2,
  MapPin,
  Minus,
  PawPrint,
  Plus,
  Truck,
  User,
} from "lucide-react";

const display = { fontFamily: "var(--font-display)" } as const;

export default function CheckoutPage() {
  const { items, totalPrice, updateQuantity, clearBowl } = useBowl();
  const { user, token } = useAuth();

  const [parentName, setParentName] = useState("");
  const [petName, setPetName] = useState("");
  const [petType, setPetType] = useState<"cat" | "dog">("cat");
  const [phone, setPhone] = useState("");
  const [address, setAddress] = useState("");
  const [paymentMethod, setPaymentMethod] = useState<"card" | "cod">("card");

  const [orderPlaced, setOrderPlaced] = useState(false);
  const [orderNumber, setOrderNumber] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (user) {
      if (user.name) setParentName((prev) => prev || user.name);
      if (user.pet_name) setPetName((prev) => prev || user.pet_name || "");
      if (user.pet_type === "cat" || user.pet_type === "dog") {
        setPetType(user.pet_type);
      }
    }
  }, [user]);

  const subtotal = totalPrice > 0 ? totalPrice : 48.0;
  const shippingFee = subtotal >= 50 ? 0 : 5.0;
  const grandTotal = subtotal + shippingFee;

  const handlePlaceOrder = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setIsSubmitting(true);

    try {
      const data = await apiRequest<{ order?: { order_number?: string } }>(
        "/orders",
        {
          method: "POST",
          token,
          fallbackError:
            "Unable to place your order right now. Please try again shortly.",
          body: {
            parent_name: parentName,
            email: user?.email || undefined,
            pet_name: petName,
            pet_type: petType,
            phone,
            address,
            payment_method: paymentMethod,
            items: items.map((i) => ({
              id: i.id,
              name: i.name,
              category: i.category,
              price: i.price,
              quantity: i.quantity,
              image: i.image,
            })),
          },
        }
      );

      setOrderNumber(data?.order?.order_number || "WAY-ORDER");
      setOrderPlaced(true);
      clearBowl();
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : "Cannot reach the Wayora API server."
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <main className="min-h-screen bg-gradient-to-b from-[#FFD4E3] via-[#FFDFEB] to-[#FFD2E2] text-[#2A1621] overflow-x-hidden">
      {/* Compact Header */}
      <section
        className="relative w-full pt-28 sm:pt-32 pb-12 px-5 sm:px-8 md:px-14"
        style={{
          background:
            "radial-gradient(75% 85% at 50% 40%, #FFB3C8 0%, #FF8FB1 45%, #FF6F9C 100%)",
        }}
      >
        <div className="max-w-[1100px] mx-auto text-center space-y-2">
          <h1
            style={display}
            className="text-white text-4xl sm:text-5xl font-bold tracking-tight"
          >
            {orderPlaced ? "Order Confirmed!" : "Checkout"}
          </h1>
          <p className="text-white/90 text-sm sm:text-base max-w-lg mx-auto">
            {orderPlaced
              ? `Thank you, ${parentName}. We are preparing ${petName}’s fresh meals.`
              : "Enter your delivery details and complete your fresh bowl order."}
          </p>
        </div>
      </section>

      {/* Main Content */}
      <section className="max-w-[1100px] mx-auto px-4 sm:px-6 -mt-6 pb-24">
        {orderPlaced ? (
          <motion.div
            initial={{ opacity: 0, scale: 0.96 }}
            animate={{ opacity: 1, scale: 1 }}
            className="max-w-xl mx-auto rounded-[36px] bg-[#FFF2F7] border border-white/85 shadow-xl p-8 sm:p-10 text-center space-y-5"
          >
            <div className="w-16 h-16 rounded-full bg-[#D9F27A] text-[#233000] flex items-center justify-center mx-auto shadow-md">
              <CheckCircle2 className="w-8 h-8" />
            </div>
            <span className="inline-block px-4 py-1 rounded-full bg-[#FFE0EC] text-[#E8457A] text-xs font-bold uppercase tracking-wider">
              Order #{orderNumber}
            </span>
            <h2 style={display} className="text-3xl font-bold text-[#1F1924]">
              Cooking for {petName}!
            </h2>
            <p className="text-sm text-[#6E5664]">
              Delivering to <span className="font-semibold text-[#1F1924]">{address}</span> ({phone})
            </p>
            <div className="pt-2 flex flex-wrap justify-center gap-3">
              <Link href="/dashboard">
                <Button variant="lime" size="default" style={display}>
                  <span>View in Pet Portal</span>
                  <ArrowRight className="w-4 h-4" />
                </Button>
              </Link>
              <Link href="/recipes">
                <Button variant="outline" size="default" style={display}>
                  <span>Browse Recipes</span>
                </Button>
              </Link>
            </div>
          </motion.div>
        ) : (
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {/* Checkout Form */}
            <form
              onSubmit={handlePlaceOrder}
              className="lg:col-span-7 rounded-[36px] bg-[#FFF2F7] border border-white/85 shadow-xl p-6 sm:p-9 space-y-6"
            >
              <h2 style={display} className="text-2xl font-bold text-[#1F1924]">
                Delivery Details
              </h2>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label
                    style={display}
                    className="block text-xs font-bold uppercase tracking-wider text-[#5C4653] mb-1.5"
                  >
                    Your Name
                  </label>
                  <div className="relative">
                    <User className="w-4 h-4 text-[#9E7B8E] absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                      type="text"
                      required
                      value={parentName}
                      onChange={(e) => setParentName(e.target.value)}
                      placeholder="Full name"
                      className="w-full pl-10 pr-3.5 py-3 rounded-2xl bg-white border border-[#F6BFD3] text-sm text-[#1F1924] focus:outline-none focus:border-[#E8457A]"
                    />
                  </div>
                </div>

                <div>
                  <label
                    style={display}
                    className="block text-xs font-bold uppercase tracking-wider text-[#5C4653] mb-1.5"
                  >
                    Pet’s Name
                  </label>
                  <div className="relative">
                    <PawPrint className="w-4 h-4 text-[#9E7B8E] absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                      type="text"
                      required
                      value={petName}
                      onChange={(e) => setPetName(e.target.value)}
                      placeholder="e.g. Mochi"
                      className="w-full pl-10 pr-3.5 py-3 rounded-2xl bg-white border border-[#F6BFD3] text-sm text-[#1F1924] focus:outline-none focus:border-[#E8457A]"
                    />
                  </div>
                </div>
              </div>

              <div>
                <label
                  style={display}
                  className="block text-xs font-bold uppercase tracking-wider text-[#5C4653] mb-1.5"
                >
                  Delivery Address
                </label>
                <div className="relative">
                  <MapPin className="w-4 h-4 text-[#9E7B8E] absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    required
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    placeholder="Street address & city"
                    className="w-full pl-10 pr-3.5 py-3 rounded-2xl bg-white border border-[#F6BFD3] text-sm text-[#1F1924] focus:outline-none focus:border-[#E8457A]"
                  />
                </div>
              </div>

              <div>
                <label
                  style={display}
                  className="block text-xs font-bold uppercase tracking-wider text-[#5C4653] mb-1.5"
                >
                  Phone Number
                </label>
                <input
                  type="tel"
                  required
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="+94 77 123 4567"
                  className="w-full px-4 py-3 rounded-2xl bg-white border border-[#F6BFD3] text-sm text-[#1F1924] focus:outline-none focus:border-[#E8457A]"
                />
              </div>

              {/* Payment Method */}
              <div className="pt-2">
                <label
                  style={display}
                  className="block text-xs font-bold uppercase tracking-wider text-[#5C4653] mb-2"
                >
                  Payment Method
                </label>
                <div className="grid grid-cols-2 gap-3">
                  <button
                    type="button"
                    onClick={() => setPaymentMethod("card")}
                    className={`p-3.5 rounded-2xl border-2 flex items-center justify-center gap-2 text-xs font-bold transition cursor-pointer ${
                      paymentMethod === "card"
                        ? "bg-[#1F1924] text-white border-[#1F1924]"
                        : "bg-white text-[#1F1924] border-[#F6BFD3]"
                    }`}
                  >
                    <CreditCard className="w-4 h-4" />
                    <span>Card Payment</span>
                  </button>

                  <button
                    type="button"
                    onClick={() => setPaymentMethod("cod")}
                    className={`p-3.5 rounded-2xl border-2 flex items-center justify-center gap-2 text-xs font-bold transition cursor-pointer ${
                      paymentMethod === "cod"
                        ? "bg-[#1F1924] text-white border-[#1F1924]"
                        : "bg-white text-[#1F1924] border-[#F6BFD3]"
                    }`}
                  >
                    <Truck className="w-4 h-4" />
                    <span>Cash on Delivery</span>
                  </button>
                </div>
              </div>

              {error && (
                <div className="flex items-start gap-2 p-3.5 rounded-2xl bg-[#FFE0E9] border border-[#F59DB8] text-[#B42353] text-xs sm:text-sm font-medium">
                  <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
                  <span>{error}</span>
                </div>
              )}

              <Button
                type="submit"
                variant="lime"
                size="lg"
                style={display}
                disabled={isSubmitting}
                className="w-full text-base h-13"
              >
                {isSubmitting ? (
                  <>
                    <Loader2 className="w-5 h-5 animate-spin" />
                    <span>Placing Order...</span>
                  </>
                ) : (
                  <>
                    <span>Place Order (${grandTotal.toFixed(2)})</span>
                    <ArrowRight className="w-5 h-5" />
                  </>
                )}
              </Button>
            </form>

            {/* Clean Bowl Summary */}
            <div className="lg:col-span-5 rounded-[36px] bg-[#FFF2F7] border border-white/85 p-6 sm:p-7 shadow-lg space-y-5">
              <div className="flex items-center justify-between border-b border-[#F7C9DA] pb-3">
                <h3 style={display} className="text-xl font-bold text-[#1F1924]">
                  Order Summary
                </h3>
                <span className="text-xs text-[#E8457A] font-semibold">
                  {items.length > 0 ? `${items.length} Item(s)` : "Tasting Box"}
                </span>
              </div>

              <div className="space-y-3 max-h-64 overflow-y-auto pr-1">
                {items.length === 0 ? (
                  <div className="p-4 rounded-2xl bg-white border border-[#F6BFD3] text-center space-y-2">
                    <p className="text-xs text-[#6E5664]">Your bowl is empty.</p>
                    <Link href="/recipes">
                      <Button variant="pink" size="sm" style={display}>
                        <span>Add Recipes</span>
                      </Button>
                    </Link>
                  </div>
                ) : (
                  items.map((item) => (
                    <div
                      key={item.id}
                      className="flex items-center justify-between gap-3 p-3 rounded-2xl bg-white border border-[#F6BFD3]"
                    >
                      <img
                        src={item.image}
                        alt={item.name}
                        className="w-12 h-12 rounded-xl object-cover shrink-0"
                      />
                      <div className="min-w-0 flex-1">
                        <h4
                          style={display}
                          className="font-bold text-xs text-[#1F1924] truncate"
                        >
                          {item.name}
                        </h4>
                        <span className="text-[11px] text-[#7A6270]">
                          ${item.price.toFixed(2)} × {item.quantity}
                        </span>
                      </div>
                      <div className="flex items-center gap-1.5 shrink-0">
                        <button
                          type="button"
                          onClick={() => updateQuantity(item.id, -1)}
                          className="w-5 h-5 rounded-full bg-[#FFE8F1] text-[#E8457A] flex items-center justify-center cursor-pointer"
                        >
                          <Minus className="w-2.5 h-2.5" />
                        </button>
                        <span className="text-xs font-bold">{item.quantity}</span>
                        <button
                          type="button"
                          onClick={() => updateQuantity(item.id, 1)}
                          className="w-5 h-5 rounded-full bg-[#FFE8F1] text-[#E8457A] flex items-center justify-center cursor-pointer"
                        >
                          <Plus className="w-2.5 h-2.5" />
                        </button>
                      </div>
                    </div>
                  ))
                )}
              </div>

              <div className="pt-3 border-t border-[#F7C9DA] space-y-2 text-xs text-[#5C4653]">
                <div className="flex justify-between">
                  <span>Subtotal</span>
                  <span className="font-semibold text-[#1F1924]">
                    ${subtotal.toFixed(2)}
                  </span>
                </div>
                <div className="flex justify-between">
                  <span>Delivery</span>
                  <span className="font-semibold text-[#2BB673]">
                    {shippingFee === 0 ? "FREE" : `$${shippingFee.toFixed(2)}`}
                  </span>
                </div>
                <div
                  style={display}
                  className="flex justify-between text-lg font-bold text-[#1F1924] pt-2 border-t border-[#F7C9DA]"
                >
                  <span>Total</span>
                  <span>${grandTotal.toFixed(2)}</span>
                </div>
              </div>
            </div>
          </div>
        )}
      </section>
    </main>
  );
}
